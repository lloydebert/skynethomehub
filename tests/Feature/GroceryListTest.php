<?php

use App\Models\GroceryItem;
use App\Models\User;

it('creates a grocery item with added_by_user relationship', function () {
    $adult = User::factory()->adult()->create();
    $item = GroceryItem::factory()->for($adult, 'addedBy')->create(['name' => 'Milk']);

    expect($item->name)->toBe('Milk')
        ->and($item->completed_at)->toBeNull()
        ->and($item->addedBy->id)->toBe($adult->id);
});

it('marks an item completed and exposes an isOpen helper', function () {
    $item = GroceryItem::factory()->create();
    expect($item->isOpen())->toBeTrue();

    $item->update(['completed_at' => now(), 'completed_by_user_id' => User::factory()->adult()->create()->id]);
    expect($item->fresh()->isOpen())->toBeFalse();
});
