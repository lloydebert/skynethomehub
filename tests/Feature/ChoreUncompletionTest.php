<?php

use App\Enums\LedgerReason;
use App\Events\ChoreUncompleted;
use App\Models\Chore;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use App\Services\ChoreCompletion;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->completion = app(ChoreCompletion::class);
    $this->kid = User::factory()->kid()->create();
    $this->adult = User::factory()->adult()->create();
});

it('writes a compensating negative row and dispatches ChoreUncompleted', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 7]);
    $this->completion->complete($chore, $this->kid);

    Event::fake([ChoreUncompleted::class]);
    $this->completion->uncomplete($chore->fresh(), $this->adult);

    expect($chore->fresh()->completed_at)->toBeNull()
        ->and($chore->fresh()->completed_by_user_id)->toBeNull();

    $rows = PointsLedgerEntry::orderBy('id')->get();
    expect($rows)->toHaveCount(2)
        ->and($rows[0]->delta)->toBe(7)
        ->and($rows[1]->delta)->toBe(-7)
        ->and($rows[1]->reason)->toBe(LedgerReason::ChoreUncompleted)
        ->and($rows[1]->reference_id)->toBe($chore->id);

    Event::assertDispatched(ChoreUncompleted::class);
});

it('allows assignee to un-complete within 5 minutes', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 5]);
    $this->completion->complete($chore, $this->kid);

    // Still within 5 minutes.
    $this->completion->uncomplete($chore->fresh(), $this->kid);
    expect($chore->fresh()->completed_at)->toBeNull();
});

it('refuses assignee un-complete past 5 minutes', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 5]);
    $this->completion->complete($chore, $this->kid);

    // Wind the clock forward 6 minutes.
    \Carbon\Carbon::setTestNow(now()->addMinutes(6));

    expect(fn () => $this->completion->uncomplete($chore->fresh(), $this->kid))
        ->toThrow(\Illuminate\Auth\Access\AuthorizationException::class);

    \Carbon\Carbon::setTestNow();
});
