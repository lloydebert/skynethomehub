<?php

use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

function loggedInAsAdultOnPersonalDevice(): User
{
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal($adult)->create();
    test()->withCookie(config('skynet.device.cookie_name'),
        Crypt::encryptString(json_encode(['device_id' => $device->id])));
    Auth::login($adult);
    return $adult;
}

function kioskWithActingKid(): User
{
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();
    $kid = User::factory()->kid()->create();
    test()->withCookie(config('skynet.device.cookie_name'),
        Crypt::encryptString(json_encode(['device_id' => $device->id])));
    app(\App\Services\KioskSession::class)->setActing($kid->id);
    return $kid;
}

it('renders the full adult nav on /grocery', function () {
    loggedInAsAdultOnPersonalDevice();

    $response = $this->get('/grocery');
    $response->assertOk()
        ->assertSee('Home', false)
        ->assertSee('Chores', false)
        ->assertSee('Grocery', false)
        ->assertSee('Calendar', false)
        ->assertSee('Rewards', false)
        ->assertSee('Templates', false)
        ->assertSee('Approvals', false)
        ->assertSee('Fulfillment', false);
});

it('hides adult-only nav items when acting as kid on kiosk', function () {
    kioskWithActingKid();

    $response = $this->get('/grocery');
    $response->assertOk()
        ->assertSee('Home', false)
        ->assertSee('Chores', false)
        ->assertSee('Grocery', false)
        ->assertSee('Calendar', false)
        ->assertSee('Rewards', false)
        ->assertDontSee('Templates', false)
        ->assertDontSee('Approvals', false)
        ->assertDontSee('Fulfillment', false);
});
