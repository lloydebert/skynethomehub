<?php

use App\Events\EventDeleted;
use App\Events\EventUpdated;
use App\Livewire\Calendar\EventForm;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event as EventFacade;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
});

it('loads an existing event and dispatches EventUpdated on save', function () {
    Auth::login($this->adult);
    $event = Event::factory()->for($this->adult, 'createdBy')->create(['title' => 'Old title']);
    EventFacade::fake([EventUpdated::class]);

    Livewire::test(EventForm::class, ['eventId' => $event->id])
        ->assertSet('title', 'Old title')
        ->set('title', 'New title')
        ->call('save')
        ->assertHasNoErrors();

    expect($event->fresh()->title)->toBe('New title');
    EventFacade::assertDispatched(EventUpdated::class, fn ($e) => $e->eventId === $event->id);
});

it('adults can delete any event and dispatches EventDeleted', function () {
    Auth::login($this->adult);
    $creator = User::factory()->adult()->create();
    $event = Event::factory()->for($creator, 'createdBy')->create();
    EventFacade::fake([EventDeleted::class]);

    Livewire::test(EventForm::class, ['eventId' => $event->id])
        ->call('delete')
        ->assertHasNoErrors();

    expect(Event::whereKey($event->id)->exists())->toBeFalse();
    EventFacade::assertDispatched(EventDeleted::class);
});

it('kid cannot edit an event they did not create', function () {
    app(\App\Services\SettingsService::class)->set('calendar.kids_can_create_events', true);
    $kid = User::factory()->kid()->create();
    $event = Event::factory()->for($this->adult, 'createdBy')->create();
    Auth::logout();
    app('request')->attributes->set('acting_user', $kid);

    Livewire::test(EventForm::class, ['eventId' => $event->id])
        ->set('title', 'Hacked')
        ->call('save')
        ->assertForbidden();
});
