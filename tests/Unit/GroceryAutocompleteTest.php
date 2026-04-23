<?php

use App\Models\GroceryItem;
use App\Models\User;
use App\Services\GroceryAutocomplete;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
});

it('returns top 20 distinct names by recency when query is empty', function () {
    // 25 items; we expect at most 20 in output, most recent first.
    foreach (range(1, 25) as $i) {
        GroceryItem::factory()->for($this->adult, 'addedBy')->create([
            'name' => "Item $i",
            'created_at' => now()->subMinutes(25 - $i),
        ]);
    }

    $service = app(GroceryAutocomplete::class);
    $results = $service->suggest('');

    expect($results)->toHaveCount(20);
    expect($results->first()['name'])->toBe('Item 25'); // most recent
});

it('case-insensitively groups identical names and ranks by most recent appearance', function () {
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Milk', 'created_at' => now()->subHours(5)]);
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'MILK', 'created_at' => now()->subMinute()]);
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Eggs', 'created_at' => now()->subHour()]);

    $service = app(GroceryAutocomplete::class);
    $results = $service->suggest('');

    // Only two distinct (case-insensitive) entries.
    expect($results)->toHaveCount(2);
    // Milk ranks first because its most recent occurrence is newer.
    expect($results->first()['name'])->toBe('MILK');
});

it('prefix-matches case-insensitively', function () {
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Milk']);
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Milk chocolate']);
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Bread']);

    $service = app(GroceryAutocomplete::class);
    $results = $service->suggest('mi');

    expect($results->pluck('name')->all())
        ->toContain('Milk')
        ->toContain('Milk chocolate')
        ->not->toContain('Bread');
});
