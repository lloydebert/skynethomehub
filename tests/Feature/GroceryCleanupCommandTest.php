<?php

use App\Models\GroceryItem;
use App\Models\User;

it('deletes completed items older than the archive window', function () {
    $adult = User::factory()->adult()->create();

    $old = GroceryItem::factory()->for($adult, 'addedBy')->create([
        'name' => 'Ancient cheese',
        'completed_at' => now()->subDays(35),
        'completed_by_user_id' => $adult->id,
    ]);
    $recentCompleted = GroceryItem::factory()->for($adult, 'addedBy')->create([
        'name' => 'Recent bread',
        'completed_at' => now()->subDays(10),
        'completed_by_user_id' => $adult->id,
    ]);
    $openAncient = GroceryItem::factory()->for($adult, 'addedBy')->create([
        'name' => 'Never done',
        'created_at' => now()->subDays(60),
    ]);

    $this->artisan('grocery:cleanup')
        ->expectsOutputToContain('1 item deleted')
        ->assertOk();

    expect(GroceryItem::whereKey($old->id)->exists())->toBeFalse()
        ->and(GroceryItem::whereKey($recentCompleted->id)->exists())->toBeTrue()
        ->and(GroceryItem::whereKey($openAncient->id)->exists())->toBeTrue();
});

it('respects the grocery.archive_days config override', function () {
    config(['skynet.grocery.archive_days' => 7]);
    $adult = User::factory()->adult()->create();

    GroceryItem::factory()->for($adult, 'addedBy')->create([
        'name' => 'Day 10',
        'completed_at' => now()->subDays(10),
        'completed_by_user_id' => $adult->id,
    ]);

    $this->artisan('grocery:cleanup')->assertOk();

    expect(GroceryItem::where('name', 'Day 10')->exists())->toBeFalse();
});
