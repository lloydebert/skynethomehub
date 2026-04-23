<?php

use App\Models\Device;
use App\Models\User;
use App\Services\KioskSession;
use Illuminate\Support\Facades\Crypt;

beforeEach(function () {
    $this->seed(\Database\Seeders\SystemUserSeeder::class);
    $this->seed(\Database\Seeders\DefaultSettingsSeeder::class);
    $this->seed(\Database\Seeders\EventCategorySeeder::class);
});

function cookieForDevice2(Device $d): string {
    return Crypt::encryptString(json_encode(['device_id' => $d->id]));
}

it('shows the device name and authenticated user on a personal device', function () {
    $adult = User::factory()->adult()->create(['name' => 'Alex']);
    $device = Device::factory()->personal()->create([
        'name' => "Alex's phone",
        'owner_user_id' => $adult->id,
        'registered_by_user_id' => $adult->id,
    ]);

    $this->actingAs($adult)
        ->withCookie(config('skynet.device.cookie_name'), cookieForDevice2($device))
        ->get('/')
        ->assertOk()
        ->assertSeeText("Alex's phone")
        ->assertSeeText('Alex');
});

it('shows the avatar strip on a kiosk device', function () {
    $adult = User::factory()->adult()->create(['name' => 'Alex']);
    User::factory()->kid()->create(['name' => 'Jake']);
    $device = Device::factory()->kiosk()->create([
        'name' => 'Kitchen Wall',
        'registered_by_user_id' => $adult->id,
    ]);

    $this->withCookie(config('skynet.device.cookie_name'), cookieForDevice2($device))
        ->get('/')
        ->assertOk()
        ->assertSeeText('Kitchen Wall')
        ->assertSeeText('Jake')
        ->assertSeeText("Who's using this?");
});

it('reflects the acting user on a kiosk after selection', function () {
    $adult = User::factory()->adult()->create();
    $kid = User::factory()->kid()->create(['name' => 'Jake']);
    $device = Device::factory()->kiosk()->create(['registered_by_user_id' => $adult->id]);

    app(KioskSession::class)->setActing($kid->id);

    $this->withCookie(config('skynet.device.cookie_name'), cookieForDevice2($device))
        ->get('/')
        ->assertOk()
        ->assertSeeText('Acting as: Jake');
});
