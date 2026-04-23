<?php

use App\Enums\DashboardPreset;
use App\Enums\DeviceKind;
use App\Models\DashboardLayout;
use App\Models\Device;
use App\Models\User;

it('creates a kiosk device with no owner', function () {
    $registrar = User::factory()->adult()->create();
    $device = Device::factory()->kiosk()->create([
        'registered_by_user_id' => $registrar->id,
    ]);

    expect($device->kind)->toBe(DeviceKind::Kiosk);
    expect($device->owner_user_id)->toBeNull();
    expect($device->registeredBy->id)->toBe($registrar->id);
});

it('creates a personal device with an owner', function () {
    $owner = User::factory()->adult()->create();
    $device = Device::factory()->personal()->create([
        'owner_user_id' => $owner->id,
        'registered_by_user_id' => $owner->id,
    ]);

    expect($device->kind)->toBe(DeviceKind::Personal);
    expect($device->owner->id)->toBe($owner->id);
});

it('has a one-to-one layout relation', function () {
    $owner = User::factory()->adult()->create();
    $device = Device::factory()->personal()->create(['owner_user_id' => $owner->id, 'registered_by_user_id' => $owner->id]);

    $layout = DashboardLayout::create([
        'device_id' => $device->id,
        'preset' => DashboardPreset::PersonalDefault->value,
        'config' => [['widget' => 'placeholder']],
    ]);

    expect($device->fresh()->layout->id)->toBe($layout->id);
    expect($device->fresh()->layout->config)->toBe([['widget' => 'placeholder']]);
});
