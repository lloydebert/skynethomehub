<?php

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use App\Events\ChoreAdded;
use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;
use App\Services\ChoreScheduler;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Carbon::setTestNow('2026-05-11 08:00:00'); // Monday morning
    $this->scheduler = app(ChoreScheduler::class);
    $this->kid = User::factory()->kid()->create();
});

afterEach(fn () => Carbon::setTestNow());

it('generates 7 daily chores for a daily fixed template', function () {
    Event::fake([ChoreAdded::class]);

    $template = ChoreTemplate::factory()->create([
        'title' => 'Clear dishes',
        'points' => 5,
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $this->kid->id],
    ]);

    $result = $this->scheduler->generate();

    expect($result['created'])->toBe(7)
        ->and(Chore::count())->toBe(7)
        ->and(Chore::first()->title)->toBe('Clear dishes')
        ->and(Chore::first()->points)->toBe(5);

    Event::assertDispatched(ChoreAdded::class, fn ($e) => $e->source === 'template');
});

it('is idempotent (second run creates zero new chores)', function () {
    Event::fake([ChoreAdded::class]);
    ChoreTemplate::factory()->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $this->kid->id],
    ]);

    $first = $this->scheduler->generate();
    $second = $this->scheduler->generate();

    expect($first['created'])->toBe(7)
        ->and($second['created'])->toBe(0);
});

it('skips inactive templates', function () {
    ChoreTemplate::factory()->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $this->kid->id],
        'active' => false,
    ]);

    $result = $this->scheduler->generate();
    expect($result['created'])->toBe(0);
});

it('generates rotation chores in rotation order', function () {
    [$a, $b, $c] = User::factory()->count(3)->kid()->create();

    ChoreTemplate::factory()->rotation([$a->id, $b->id, $c->id])->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
    ]);

    $this->scheduler->generate();

    $assignees = Chore::orderBy('due_at')->pluck('assigned_user_id')->take(4)->all();
    expect($assignees)->toBe([$a->id, $b->id, $c->id, $a->id]); // wrap on day 4
});

it('catches up one day of missed tick capped at today', function () {
    // Template existed for weeks; scheduler last ran N days ago.
    Carbon::setTestNow('2026-05-11 08:00:00');

    ChoreTemplate::factory()->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $this->kid->id],
        'created_at' => Carbon::parse('2026-04-01'),
    ]);

    // Simulate that yesterday's generation was missed by running today.
    // The scheduler should create yesterday's chore capped at "today 23:59" plus today's + 5 future days.
    $result = $this->scheduler->generate();

    // Window: today through +6 days = 7 rows, plus one catchup for yesterday.
    expect($result['created'])->toBe(8);

    // The catchup row should have due_at within today (cap).
    $catchup = Chore::orderBy('due_at')->first();
    expect($catchup->due_at->lte(now()->endOfDay()))->toBeTrue();
});
