<?php

use App\Enums\LedgerReason;
use App\Events\ChoreCompleted;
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

it('credits the assignee and dispatches ChoreCompleted when assignee taps Done', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 7]);
    Event::fake([ChoreCompleted::class]);

    $this->completion->complete($chore, $this->kid);

    expect($chore->fresh()->completed_at)->not->toBeNull()
        ->and($chore->fresh()->completed_by_user_id)->toBe($this->kid->id);

    $entry = PointsLedgerEntry::latest('id')->first();
    expect($entry->user_id)->toBe($this->kid->id)
        ->and($entry->delta)->toBe(7)
        ->and($entry->reason)->toBe(LedgerReason::ChoreCompleted)
        ->and($entry->reference_id)->toBe($chore->id);

    Event::assertDispatched(ChoreCompleted::class, fn ($e) =>
        $e->choreId === $chore->id &&
        $e->assigneeId === $this->kid->id &&
        $e->completedByUserId === $this->kid->id
    );
});

it('credits assignee (not adult) when an adult completes on their behalf', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 5]);
    Event::fake([ChoreCompleted::class]);

    $this->completion->complete($chore, $this->adult);

    $entry = PointsLedgerEntry::latest('id')->first();
    expect($entry->user_id)->toBe($this->kid->id) // assignee
        ->and($entry->delta)->toBe(5);
});

it('is idempotent (second complete is a no-op)', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 5]);

    $this->completion->complete($chore, $this->kid);
    $this->completion->complete($chore->fresh(), $this->kid);

    expect(PointsLedgerEntry::count())->toBe(1);
});

it('refuses when policy denies (another kid)', function () {
    $otherKid = User::factory()->kid()->create();
    $chore = Chore::factory()->for($this->kid, 'assignee')->create();

    expect(fn () => $this->completion->complete($chore, $otherKid))
        ->toThrow(\Illuminate\Auth\Access\AuthorizationException::class);
});
