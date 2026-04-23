<?php

use App\Enums\DeviceKind;
use App\Exceptions\PinRequiredException;
use App\Models\Device;
use App\Models\User;
use App\Services\KioskPinGate;
use App\Services\KioskSession;
use App\Services\SettingsService;

beforeEach(function () {
    $this->gate = app(KioskPinGate::class);
    $this->session = app(KioskSession::class);
    $this->settings = app(SettingsService::class);
});

it('no-ops on a non-kiosk device', function () {
    $kid = User::factory()->kid(pin: '1234')->create();
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal($adult)->create();
    $this->settings->set('kiosk.require_pin_for_sensitive_actions', true);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $kid);

    // Expect no exception.
    $this->gate->ensure('reward.request');
    expect(true)->toBeTrue();
});

it('no-ops for an adult actor even on a kiosk', function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();
    $this->settings->set('kiosk.require_pin_for_sensitive_actions', true);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $adult);

    $this->gate->ensure('event.create');
    expect(true)->toBeTrue();
});

it('no-ops when the setting is disabled', function () {
    $kid = User::factory()->kid(pin: '1234')->create();
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();

    $this->settings->set('kiosk.require_pin_for_sensitive_actions', false);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $kid);

    $this->gate->ensure('reward.request');
    expect(true)->toBeTrue();
});

it('no-ops when the kid has no PIN set', function () {
    $kid = User::factory()->kid(pin: null)->create();
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();
    $this->settings->set('kiosk.require_pin_for_sensitive_actions', true);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $kid);

    $this->gate->ensure('reward.request');
    expect(true)->toBeTrue();
});

it('throws PinRequiredException for a gated kid-on-kiosk action', function () {
    $kid = User::factory()->kid(pin: '1234')->create();
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();
    $this->settings->set('kiosk.require_pin_for_sensitive_actions', true);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $kid);

    expect(fn () => $this->gate->ensure('reward.request'))->toThrow(PinRequiredException::class);
});

it('honors the 30s re-verify window after a successful PIN', function () {
    $kid = User::factory()->kid(pin: '1234')->create();
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();
    $this->settings->set('kiosk.require_pin_for_sensitive_actions', true);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $kid);

    $this->session->markPinVerified($kid->id);

    $this->gate->ensure('reward.request');
    expect(true)->toBeTrue(); // no throw within window

    // Past the reverify window.
    \Carbon\Carbon::setTestNow(now()->addSeconds(31));
    expect(fn () => $this->gate->ensure('reward.request'))->toThrow(PinRequiredException::class);
    \Carbon\Carbon::setTestNow();
});
