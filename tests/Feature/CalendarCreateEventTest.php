<?php

use App\Events\EventCreated;
use App\Livewire\Calendar\EventForm;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event as EventFacade;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    Auth::login($this->adult);
    $this->category = EventCategory::first() ?? EventCategory::create(['name' => 'Family', 'color' => '#ff8800']);
});

it('creates a timed event and dispatches EventCreated', function () {
    EventFacade::fake([EventCreated::class]);

    Livewire::test(EventForm::class)
        ->set('title', 'Dinner with Grandma')
        ->set('startDate', now()->addDay()->toDateString())
        ->set('startTime', '18:00')
        ->set('endDate', now()->addDay()->toDateString())
        ->set('endTime', '20:00')
        ->set('allDay', false)
        ->set('categoryId', $this->category->id)
        ->set('attendees', [$this->adult->id])
        ->call('save')
        ->assertHasNoErrors();

    $event = Event::latest('id')->first();
    expect($event->title)->toBe('Dinner with Grandma')
        ->and($event->all_day)->toBeFalse()
        ->and($event->start_at->format('H:i'))->toBe('18:00')
        ->and($event->end_at->format('H:i'))->toBe('20:00')
        ->and($event->attendees->pluck('id')->all())->toBe([$this->adult->id]);

    EventFacade::assertDispatched(EventCreated::class, fn ($e) => $e->eventId === $event->id);
});

it('creates an all-day event stored 00:00 → 23:59:59', function () {
    EventFacade::fake([EventCreated::class]);

    Livewire::test(EventForm::class)
        ->set('title', 'Sophie birthday')
        ->set('startDate', '2026-05-10')
        ->set('allDay', true)
        ->call('save')
        ->assertHasNoErrors();

    $event = Event::latest('id')->first();
    expect($event->all_day)->toBeTrue()
        ->and($event->start_at->format('H:i:s'))->toBe('00:00:00')
        ->and($event->end_at->format('H:i:s'))->toBe('23:59:59');
});

it('defaults end_at to start_at + 1 hour when omitted on a timed event', function () {
    Livewire::test(EventForm::class)
        ->set('title', 'Quick call')
        ->set('startDate', '2026-05-10')
        ->set('startTime', '14:30')
        ->set('allDay', false)
        ->call('save')
        ->assertHasNoErrors();

    $event = Event::latest('id')->first();
    expect($event->end_at->format('H:i'))->toBe('15:30');
});

it('rejects end_at before start_at', function () {
    Livewire::test(EventForm::class)
        ->set('title', 'Backwards event')
        ->set('startDate', '2026-05-10')
        ->set('startTime', '14:00')
        ->set('endDate', '2026-05-10')
        ->set('endTime', '13:00')
        ->set('allDay', false)
        ->call('save')
        ->assertHasErrors(['endTime']);
});

it('forbids kid creation when setting is off', function () {
    app(\App\Services\SettingsService::class)->set('calendar.kids_can_create_events', false);
    $kid = User::factory()->kid()->create();
    Auth::logout();
    app('request')->attributes->set('acting_user', $kid);

    Livewire::test(EventForm::class)
        ->set('title', 'Treehouse meeting')
        ->set('startDate', '2026-05-10')
        ->set('startTime', '14:00')
        ->set('allDay', false)
        ->call('save')
        ->assertForbidden();
});
