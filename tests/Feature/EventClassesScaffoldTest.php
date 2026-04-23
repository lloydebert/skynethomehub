<?php

use App\Events\ChoreAdded;
use App\Events\ChoreCompleted;
use App\Events\ChoreUncompleted;
use App\Events\EventCreated;
use App\Events\EventDeleted;
use App\Events\EventUpdated;
use App\Events\GroceryItemAdded;
use App\Events\GroceryItemCompleted;
use App\Events\GroceryItemReopened;
use App\Events\PointsAdjusted;
use App\Events\RewardDecided;
use App\Events\RewardFulfilled;
use App\Events\RewardRequested;

it('instantiates every 1B event class with a payload', function () {
    expect(new ChoreAdded(choreId: 1, assigneeId: 2, dueAt: now(), source: 'template'))
        ->choreId->toBe(1)
        ->source->toBe('template');

    expect(new ChoreCompleted(choreId: 1, assigneeId: 2, completedByUserId: 3))->choreId->toBe(1);
    expect(new ChoreUncompleted(choreId: 1, assigneeId: 2, uncompletedByUserId: 3))->choreId->toBe(1);
    expect(new RewardRequested(redemptionId: 1, userId: 2, rewardId: 3))->redemptionId->toBe(1);
    expect(new RewardDecided(redemptionId: 1, decision: 'approved', decidedByUserId: 2))->decision->toBe('approved');
    expect(new RewardFulfilled(redemptionId: 1, userId: 2, decidedByUserId: 3))->redemptionId->toBe(1);
    expect(new PointsAdjusted(userId: 1, delta: -5, note: 'Lost remote', adjustedByUserId: 2))->delta->toBe(-5);
    expect(new EventCreated(eventId: 1, createdByUserId: 2))->eventId->toBe(1);
    expect(new EventUpdated(eventId: 1))->eventId->toBe(1);
    expect(new EventDeleted(eventId: 1))->eventId->toBe(1);
    expect(new GroceryItemAdded(itemId: 1, name: 'Milk', addedByUserId: 2))->name->toBe('Milk');
    expect(new GroceryItemCompleted(itemId: 1, completedByUserId: 2))->itemId->toBe(1);
    expect(new GroceryItemReopened(itemId: 1, reopenedByUserId: 2))->itemId->toBe(1);
});

it('every event class uses Dispatchable trait', function () {
    $classes = [
        ChoreAdded::class, ChoreCompleted::class, ChoreUncompleted::class,
        RewardRequested::class, RewardDecided::class, RewardFulfilled::class, PointsAdjusted::class,
        EventCreated::class, EventUpdated::class, EventDeleted::class,
        GroceryItemAdded::class, GroceryItemCompleted::class, GroceryItemReopened::class,
    ];

    foreach ($classes as $class) {
        expect(trait_uses_recursive($class))
            ->toHaveKey(\Illuminate\Foundation\Events\Dispatchable::class);
    }
});
