<?php

use App\Enums\DashboardPreset;
use App\Models\DashboardLayout;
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

it('shows coming-soon on a personal device', function () {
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
        ->assertSeeText('Your dashboard is coming soon.');
});

it('shows the avatar strip on a kiosk device', function () {
    $adult = User::factory()->adult()->create(['name' => 'Alex']);
    User::factory()->kid()->create(['name' => 'Jake']);
    $device = Device::factory()->kiosk()->create([
        'name' => 'Kitchen Wall',
        'registered_by_user_id' => $adult->id,
    ]);
    DashboardLayout::create([
        'device_id' => $device->id,
        'preset' => DashboardPreset::KioskDefault->value,
        'config' => [['widget' => 'avatar_strip']],
    ]);

    $this->withCookie(config('skynet.device.cookie_name'), cookieForDevice2($device))
        ->get('/')
        ->assertOk()
        ->assertSeeText('Jake')
        ->assertSeeText("Who's using this?");
});

it('reflects the acting user in the avatar strip on a kiosk', function () {
    $adult = User::factory()->adult()->create();
    $kid = User::factory()->kid()->create(['name' => 'Jake']);
    $device = Device::factory()->kiosk()->create(['registered_by_user_id' => $adult->id]);
    DashboardLayout::create([
        'device_id' => $device->id,
        'preset' => DashboardPreset::KioskDefault->value,
        'config' => [['widget' => 'avatar_strip']],
    ]);

    app(KioskSession::class)->setActing($kid->id);

    $this->withCookie(config('skynet.device.cookie_name'), cookieForDevice2($device))
        ->get('/')
        ->assertOk()
        ->assertSeeText('Jake');
});
