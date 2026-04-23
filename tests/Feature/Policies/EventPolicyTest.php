<?php

use App\Models\Event;
use App\Models\User;
use App\Policies\EventPolicy;
use App\Services\SettingsService;

beforeEach(function () {
    $this->policy = new EventPolicy(app(SettingsService::class));
    $this->settings = app(SettingsService::class);
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
});

it('lets anyone view any event', function () {
    $event = Event::factory()->for($this->adult, 'createdBy')->create();
    expect($this->policy->viewAny($this->adult))->toBeTrue()
        ->and($this->policy->view($this->kid, $event))->toBeTrue();
});

it('always lets adults create', function () {
    $this->settings->set('calendar.kids_can_create_events', false);
    expect($this->policy->create($this->adult))->toBeTrue();
});

it('gates kid creation on settings.calendar.kids_can_create_events', function () {
    $this->settings->set('calendar.kids_can_create_events', true);
    expect($this->policy->create($this->kid))->toBeTrue();

    $this->settings->set('calendar.kids_can_create_events', false);
    expect($this->policy->create($this->kid))->toBeFalse();
});

it('lets adults edit any event', function () {
    $event = Event::factory()->for(User::factory()->adult()->create(), 'createdBy')->create();
    expect($this->policy->update($this->adult, $event))->toBeTrue()
        ->and($this->policy->delete($this->adult, $event))->toBeTrue();
});

it('lets a kid edit only their own events', function () {
    $kidEvent = Event::factory()->for($this->kid, 'createdBy')->create();
    $otherEvent = Event::factory()->for(User::factory()->adult()->create(), 'createdBy')->create();

    expect($this->policy->update($this->kid, $kidEvent))->toBeTrue()
        ->and($this->policy->update($this->kid, $otherEvent))->toBeFalse()
        ->and($this->policy->delete($this->kid, $kidEvent))->toBeTrue()
        ->and($this->policy->delete($this->kid, $otherEvent))->toBeFalse();
});
