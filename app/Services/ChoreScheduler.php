<?php

namespace App\Services;

use App\Events\ChoreAdded;
use App\Models\Chore;
use App\Models\ChoreTemplate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

class ChoreScheduler
{
    public function __construct(
        private CadencePlanner $planner,
        private RotationAdvancer $rotator,
    ) {}

    public function generate(): array
    {
        $today = CarbonImmutable::today();
        $windowDays = (int) config('skynet.chores.generation_window_days', 7);
        $windowEnd = $today->addDays($windowDays - 1);
        $globalCatchupStart = $today->subDay(); // one-day catchup per spec

        $created = 0;
        $skipped = 0;

        foreach (ChoreTemplate::query()->where('active', true)->get() as $template) {
            try {
                // Catchup can't reach back before the template was created — a template born today
                // didn't "miss" yesterday, so we don't fabricate a yesterday chore for it.
                $perTemplateCatchupStart = ($template->created_at && CarbonImmutable::parse($template->created_at)->startOfDay()->gt($globalCatchupStart))
                    ? CarbonImmutable::parse($template->created_at)->startOfDay()
                    : $globalCatchupStart;

                $dates = $this->planner->datesFor($template, $perTemplateCatchupStart, $windowEnd);
                foreach ($dates as $date) {
                    // Catchup rows keep their original cadence-date due_at so they show as "overdue"
                    // in the chores list. The per-template clamp + 1-day global catchup window
                    // already bounds the number of retroactive rows; no further cap needed.
                    $dueAt = $date->endOfDay();

                    // Idempotency: skip if a row already exists for this template/date.
                    $exists = Chore::query()
                        ->where('chore_template_id', $template->id)
                        ->whereDate('due_at', $date->toDateString())
                        ->exists();
                    if ($exists) {
                        $skipped++;
                        continue;
                    }

                    $assignee = $this->resolveAssignee($template, $date);
                    if ($assignee === null) {
                        Log::warning('Chore generation skipped: no valid assignee', [
                            'template_id' => $template->id,
                            'assignment_config' => $template->assignment_config,
                        ]);
                        $skipped++;
                        continue;
                    }

                    $chore = Chore::create([
                        'chore_template_id' => $template->id,
                        'title' => $template->title,
                        'points' => $template->points,
                        'assigned_user_id' => $assignee->id,
                        'due_at' => $dueAt,
                    ]);

                    ChoreAdded::dispatch($chore->id, $assignee->id, $chore->due_at, 'template');
                    $created++;
                }
            } catch (\Throwable $e) {
                Log::error('Chore template generation failed', [
                    'template_id' => $template->id,
                    'error' => $e->getMessage(),
                ]);
                // Continue with other templates.
            }
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    private function resolveAssignee(ChoreTemplate $template, CarbonImmutable $date)
    {
        if ($template->assignment_type->value === 'fixed') {
            $userId = $template->assignment_config['user_id'] ?? null;
            return $userId ? \App\Models\User::find($userId) : null;
        }

        return $this->rotator->next($template, $date);
    }
}
