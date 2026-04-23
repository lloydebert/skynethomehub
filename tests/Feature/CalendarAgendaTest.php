<?php

use App\Livewire\Calendar\Agenda;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    Auth::login($this->adult);
});

it('lists events in the default 30-day window, grouped by day and sorted by start_at', function () {
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'Tomorrow morning', 'start_at' => now()->addDay()->setTime(9, 0), 'end_at' => now()->addDay()->setTime(10, 0), 'all_day' => false,
    ]);
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'Tomorrow evening', 'start_at' => now()->addDay()->setTime(19, 0), 'end_at' => now()->addDay()->setTime(20, 0), 'all_day' => false,
    ]);
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'Next week', 'start_at' => now()->addDays(7)->setTime(12, 0), 'end_at' => now()->addDays(7)->setTime(13, 0), 'all_day' => false,
    ]);
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'Way out', 'start_at' => now()->addDays(60)->setTime(9, 0), 'all_day' => true,
    ]);

    $test = Livewire::test(Agenda::class);

    $grouped = $test->viewData('grouped');
    expect($grouped)->toHaveCount(2); // tomorrow + next-week
    $keys = array_keys($grouped);
    $firstDayEvents = $grouped[$keys[0]];
    expect($firstDayEvents[0]->title)->toBe('Tomorrow morning')
        ->and($firstDayEvents[1]->title)->toBe('Tomorrow evening');
});

it('places all-day events before timed events within the same day', function () {
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'Timed', 'start_at' => now()->addDay()->setTime(10, 0), 'end_at' => now()->addDay()->setTime(11, 0), 'all_day' => false,
    ]);
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'All day', 'start_at' => now()->addDay()->startOfDay(), 'end_at' => now()->addDay()->endOfDay(), 'all_day' => true,
    ]);

    $grouped = Livewire::test(Agenda::class)->viewData('grouped');
    $firstDay = array_values($grouped)[0];
    expect($firstDay[0]->title)->toBe('All day');
});

it('honors the range selector', function () {
    Event::factory()->for($this->adult, 'createdBy')->create(['start_at' => now()->addDays(45)->setTime(9, 0), 'all_day' => false]);

    $grouped30 = Livewire::test(Agenda::class)->viewData('grouped');
    expect($grouped30)->toBeEmpty();

    $grouped90 = Livewire::test(Agenda::class)->set('rangeDays', 90)->viewData('grouped');
    expect($grouped90)->toHaveCount(1);
});
