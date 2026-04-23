<?php

use App\Models\Device;
use App\Models\User;
use App\Services\KioskSession;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'skynet.device', 'skynet.acting'])->get('/_test/acting', function () {
        return response()->json([
            'acting_id' => request()->attributes->get('acting_user')?->id,
        ]);
    });
});

function cookieForDevice(Device $d): string {
    return Crypt::encryptString(json_encode(['device_id' => $d->id]));
}

it('sets acting_user from auth on a personal device', function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal()->create([
        'owner_user_id' => $adult->id,
        'registered_by_user_id' => $adult->id,
    ]);

    $this->actingAs($adult)
        ->withCookie(config('skynet.device.cookie_name'), cookieForDevice($device))
        ->get('/_test/acting')
        ->assertOk()
        ->assertJson(['acting_id' => $adult->id]);
});

it('sets acting_user from KioskSession on a kiosk device', function () {
    $adult = User::factory()->adult()->create();
    $kid = User::factory()->kid()->create();
    $device = Device::factory()->kiosk()->create(['registered_by_user_id' => $adult->id]);

    app(KioskSession::class)->setActing($kid->id);

    $this->withCookie(config('skynet.device.cookie_name'), cookieForDevice($device))
        ->get('/_test/acting')
        ->assertOk()
        ->assertJson(['acting_id' => $kid->id]);
});

it('leaves acting_user null on a kiosk with no selection', function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk()->create(['registered_by_user_id' => $adult->id]);

    $this->withCookie(config('skynet.device.cookie_name'), cookieForDevice($device))
        ->get('/_test/acting')
        ->assertOk()
        ->assertJson(['acting_id' => null]);
});
