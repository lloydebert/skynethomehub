<?php

use App\Services\SettingsService;

beforeEach(function () {
    $this->svc = app(SettingsService::class);
});

it('returns a default for an unknown key', function () {
    expect($this->svc->get('nope.nothing', 'fallback'))->toBe('fallback');
});

it('stores and retrieves scalar values', function () {
    $this->svc->set('grocery.kids_can_add', true);
    expect($this->svc->get('grocery.kids_can_add', false))->toBeTrue();

    $this->svc->set('kiosk.idle_timeout_seconds', 300);
    expect($this->svc->get('kiosk.idle_timeout_seconds', 0))->toBe(300);

    $this->svc->set('timezone', 'America/Chicago');
    expect($this->svc->get('timezone'))->toBe('America/Chicago');
});

it('stores and retrieves array values', function () {
    $this->svc->set('foo', ['a', 'b', 'c']);
    expect($this->svc->get('foo'))->toBe(['a', 'b', 'c']);
});

it('returns booleans with the boolean helper', function () {
    $this->svc->set('flag', true);
    expect($this->svc->bool('flag'))->toBeTrue();

    $this->svc->set('flag', false);
    expect($this->svc->bool('flag'))->toBeFalse();

    expect($this->svc->bool('missing', true))->toBeTrue();
});
