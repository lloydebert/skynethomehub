<?php

use App\Enums\DashboardPreset;
use App\Enums\DeviceKind;
use App\Models\DashboardLayout;
use App\Models\Device;
use Illuminate\Support\Facades\Crypt;

it('renders kiosk preset with grocery_peek live and unknown slots placeheld', function () {
    $adult = \App\Models\User::factory()->create(['role' => \App\Enums\UserRole::Adult]);
    $device = Device::factory()->kiosk($adult)->create(['name' => 'Kiosk']);
    DashboardLayout::create([
        'device_id' => $device->id,
        'preset' => DashboardPreset::KioskDefault->value,
        'config' => [
            ['widget' => 'avatar_strip'],
            ['widget' => 'grocery_peek', 'size' => 'small', 'limit' => 8],
            ['widget' => 'today_events', 'size' => 'large'],
            ['widget' => 'family_chores', 'size' => 'medium'],
        ],
    ]);

    $cookie = Crypt::encryptString(json_encode(['device_id' => $device->id]));
    $this->withCookie(config('skynet.device.cookie_name'), $cookie);

    $response = $this->get('/');
    $response->assertOk()
        ->assertSeeText('Grocery')
        ->assertSeeText('today_events')
        ->assertSeeText('Coming in 1C₂')
        ->assertSeeText('family_chores');
});

it('renders personal preset as dashboard-coming-soon', function () {
    $adult = \App\Models\User::factory()->create(['role' => \App\Enums\UserRole::Adult]);
    $device = Device::factory()->personal($adult)->create(['name' => 'Phone']);
    DashboardLayout::create([
        'device_id' => $device->id,
        'preset' => DashboardPreset::PersonalDefault->value,
        'config' => [['widget' => 'placeholder']],
    ]);

    $cookie = Crypt::encryptString(json_encode(['device_id' => $device->id]));
    $this->withCookie(config('skynet.device.cookie_name'), $cookie);

    $response = $this->get('/');
    $response->assertOk()
        ->assertSeeText('Your dashboard is coming soon.')
        ->assertSeeText('personal');
});

it('renders tablet-personal preset as dashboard-coming-soon', function () {
    $adult = \App\Models\User::factory()->create(['role' => \App\Enums\UserRole::Adult]);
    $device = Device::factory()->create([
        'kind' => DeviceKind::TabletPersonal,
        'name' => 'iPad',
        'owner_user_id' => $adult->id,
        'registered_by_user_id' => $adult->id,
    ]);
    DashboardLayout::create([
        'device_id' => $device->id,
        'preset' => DashboardPreset::TabletDefault->value,
        'config' => [['widget' => 'placeholder']],
    ]);

    $cookie = Crypt::encryptString(json_encode(['device_id' => $device->id]));
    $this->withCookie(config('skynet.device.cookie_name'), $cookie);

    $response = $this->get('/');
    $response->assertOk()
        ->assertSeeText('Your dashboard is coming soon.')
        ->assertSeeText('tablet_personal');
});
