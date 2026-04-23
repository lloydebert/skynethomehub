<?php

use App\Models\User;
use App\Services\KioskSession;

beforeEach(function () {
    session()->flush();
    $this->svc = app(KioskSession::class);
});

it('returns null acting user when nothing is set', function () {
    expect($this->svc->actingUser())->toBeNull();
});

it('sets and reads the acting user', function () {
    $kid = User::factory()->kid()->create();

    $this->svc->setActing($kid->id);

    $actor = $this->svc->actingUser();
    expect($actor)->not->toBeNull();
    expect($actor->id)->toBe($kid->id);
});

it('clears the acting user after idle timeout', function () {
    config()->set('skynet.kiosk.acting_user_idle_timeout_seconds', 60);
    $kid = User::factory()->kid()->create();

    $this->svc->setActing($kid->id);
    expect($this->svc->actingUser()->id)->toBe($kid->id);

    $this->travel(61)->seconds();

    expect($this->svc->actingUser())->toBeNull();
});

it('refreshes the timeout on explicit touch', function () {
    config()->set('skynet.kiosk.acting_user_idle_timeout_seconds', 60);
    $kid = User::factory()->kid()->create();

    $this->svc->setActing($kid->id);
    $this->travel(30)->seconds();
    $this->svc->touch();
    $this->travel(45)->seconds();

    expect($this->svc->actingUser()->id)->toBe($kid->id);
});

it('clears explicitly', function () {
    $kid = User::factory()->kid()->create();
    $this->svc->setActing($kid->id);
    $this->svc->clear();
    expect($this->svc->actingUser())->toBeNull();
});
