<?php

use App\Models\EventCategory;
use Database\Seeders\EventCategorySeeder;

it('seeds the five default categories with unique colors', function () {
    $this->seed(EventCategorySeeder::class);

    $names = EventCategory::pluck('name')->sort()->values()->all();
    expect($names)->toBe(['Family', 'Personal', 'School', 'Sports', 'Work']);

    $colors = EventCategory::pluck('color')->all();
    expect($colors)->toHaveCount(5)
        ->and(array_unique($colors))->toHaveCount(5);

    foreach ($colors as $color) {
        expect($color)->toMatch('/^#[0-9a-fA-F]{6}$/');
    }
});

it('is idempotent', function () {
    $this->seed(EventCategorySeeder::class);
    $this->seed(EventCategorySeeder::class);

    expect(EventCategory::count())->toBe(5);
});
