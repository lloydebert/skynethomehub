<?php

namespace App\Services;

use App\Enums\LedgerReason;
use App\Events\ChoreCompleted;
use App\Events\ChoreUncompleted;
use App\Models\Chore;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChoreCompletion
{
    public function __construct(private PointsLedger $ledger) {}

    public function complete(Chore $chore, User $actor): void
    {
        // Idempotent short-circuit runs before Gate because ChorePolicy::complete
        // denies once completed_at is set; without this a second call throws.
        if ($chore->completed_at !== null) {
            return;
        }

        if (! Gate::forUser($actor)->allows('complete', $chore)) {
            throw new AuthorizationException('Cannot complete this chore.');
        }

        DB::transaction(function () use ($chore, $actor) {
            $chore->update([
                'completed_at' => now(),
                'completed_by_user_id' => $actor->id,
            ]);

            $this->ledger->credit(
                $chore->assignee,
                $chore->points,
                LedgerReason::ChoreCompleted,
                $chore->id,
            );

            ChoreCompleted::dispatch($chore->id, $chore->assigned_user_id, $actor->id);
        });
    }

    public function uncomplete(Chore $chore, User $actor): void
    {
        if ($chore->completed_at === null) {
            return;
        }

        if (! Gate::forUser($actor)->allows('uncomplete', $chore)) {
            throw new AuthorizationException('Cannot un-complete this chore.');
        }

        DB::transaction(function () use ($chore, $actor) {
            $this->ledger->debit(
                $chore->assignee,
                $chore->points,
                LedgerReason::ChoreUncompleted,
                $chore->id,
            );

            $chore->update([
                'completed_at' => null,
                'completed_by_user_id' => null,
            ]);

            ChoreUncompleted::dispatch($chore->id, $chore->assigned_user_id, $actor->id);
        });
    }
}
