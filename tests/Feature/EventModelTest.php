<?php

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;

it('creates an event with creator and category', function () {
    $adult = User::factory()->adult()->create();
    $category = EventCategory::first() ?? EventCategory::create(['name' => 'Family', 'color' => '#ff8800']);

    $event = Event::factory()
        ->for($adult, 'createdBy')
        ->for($category, 'category')
        ->create([
            'title' => 'Dinner with Grandma',
            'start_at' => now()->addDay()->setTime(18, 0),
            'end_at' => now()->addDay()->setTime(20, 0),
            'all_day' => false,
        ]);

    expect($event->title)->toBe('Dinner with Grandma')
        ->and($event->createdBy->id)->toBe($adult->id)
        ->and($event->category->id)->toBe($category->id)
        ->and($event->all_day)->toBeFalse();
});

it('supports attendees via many-to-many on a composite-PK pivot', function () {
    $adult = User::factory()->adult()->create();
    $kid1 = User::factory()->kid()->create();
    $kid2 = User::factory()->kid()->create();
    $event = Event::factory()->for($adult, 'createdBy')->create();

    $event->attendees()->sync([$kid1->id, $kid2->id]);

    expect($event->attendees()->count())->toBe(2)
        ->and($event->attendees->pluck('id')->all())->toEqualCanonicalizing([$kid1->id, $kid2->id]);
});

it('casts all_day to bool and start_at/end_at to Carbon', function () {
    $event = Event::factory()->create(['all_day' => 1]);
    expect($event->all_day)->toBeTrue()
        ->and($event->start_at)->toBeInstanceOf(\Carbon\CarbonInterface::class);
});
