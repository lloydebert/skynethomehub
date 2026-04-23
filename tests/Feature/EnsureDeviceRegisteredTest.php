<?php

use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'skynet.device'])->get('/_test/device', function () {
        return response()->json(['device_id' => request()->attributes->get('skynet_device')?->id]);
    });
});

it('redirects to /register-device when no cookie is set', function () {
    $this->get('/_test/device')->assertRedirect('/register-device');
});

it('redirects when the cookie is present but the device no longer exists', function () {
    $payload = Crypt::encryptString(json_encode(['device_id' => 9999]));

    $this->withCookie(config('skynet.device.cookie_name'), $payload)
        ->get('/_test/device')
        ->assertRedirect('/register-device');
});

it('passes through when the cookie points at an existing device', function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal()->create([
        'owner_user_id' => $adult->id,
        'registered_by_user_id' => $adult->id,
    ]);

    $payload = Crypt::encryptString(json_encode(['device_id' => $device->id]));

    $this->withCookie(config('skynet.device.cookie_name'), $payload)
        ->get('/_test/device')
        ->assertOk()
        ->assertJson(['device_id' => $device->id]);
});

it('updates last_seen_at on successful pass-through', function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal()->create([
        'owner_user_id' => $adult->id,
        'registered_by_user_id' => $adult->id,
        'last_seen_at' => null,
    ]);

    $payload = Crypt::encryptString(json_encode(['device_id' => $device->id]));
    $this->withCookie(config('skynet.device.cookie_name'), $payload)->get('/_test/device');

    expect($device->fresh()->last_seen_at)->not->toBeNull();
});
