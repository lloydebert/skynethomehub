<?php

use App\Livewire\Calendar\MonthStrip;
use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-05-15 12:00:00');
    $this->adult = User::factory()->adult()->create();
    Auth::login($this->adult);
});

afterEach(fn () => Carbon::setTestNow());

it('renders dots on days with events in the current month', function () {
    Event::factory()->for($this->adult, 'createdBy')->create(['start_at' => '2026-05-17 14:00', 'end_at' => '2026-05-17 15:00', 'all_day' => false]);
    Event::factory()->for($this->adult, 'createdBy')->create(['start_at' => '2026-05-22 00:00', 'end_at' => '2026-05-22 23:59', 'all_day' => true]);

    $test = Livewire::test(MonthStrip::class);
    $daysWithEvents = $test->viewData('daysWithEvents');

    expect($daysWithEvents)->toContain('2026-05-17')
        ->and($daysWithEvents)->toContain('2026-05-22')
        ->and($daysWithEvents)->not->toContain('2026-05-16');
});

it('includes every day a multi-day event spans', function () {
    Event::factory()->for($this->adult, 'createdBy')->create([
        'start_at' => '2026-05-18 09:00',
        'end_at' => '2026-05-20 17:00',
        'all_day' => false,
    ]);

    $days = Livewire::test(MonthStrip::class)->viewData('daysWithEvents');
    expect($days)->toContain('2026-05-18', '2026-05-19', '2026-05-20');
});

it('advances to next month via step', function () {
    Event::factory()->for($this->adult, 'createdBy')->create(['start_at' => '2026-06-05 10:00', 'end_at' => '2026-06-05 11:00', 'all_day' => false]);

    $test = Livewire::test(MonthStrip::class)->call('step', 1);
    expect($test->viewData('monthCursor')->format('Y-m'))->toBe('2026-06')
        ->and($test->viewData('daysWithEvents'))->toContain('2026-06-05');
});
