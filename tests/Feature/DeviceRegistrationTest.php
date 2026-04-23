<?php

use App\Enums\DeviceKind;
use App\Livewire\Devices\Register;
use App\Models\Device;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(\Database\Seeders\SystemUserSeeder::class);
    $this->seed(\Database\Seeders\DefaultSettingsSeeder::class);
    $this->seed(\Database\Seeders\EventCategorySeeder::class);
});

it('shows the registration page when no device cookie is set', function () {
    User::factory()->adult()->create(['email' => 'a@b.c', 'password' => 'password']);

    $this->get('/register-device')
        ->assertOk()
        ->assertSeeText('Register this device');
});

it('registers a personal device and redirects home', function () {
    $adult = User::factory()->adult()->create();

    Livewire::actingAs($adult)
        ->test(Register::class)
        ->set('email', $adult->email)
        ->set('password', 'password')
        ->set('name', 'Alex iPhone')
        ->set('kind', DeviceKind::Personal->value)
        ->call('register')
        ->assertRedirect('/');

    expect(Device::count())->toBe(1);
    $device = Device::first();
    expect($device->name)->toBe('Alex iPhone');
    expect($device->kind)->toBe(DeviceKind::Personal);
    expect($device->owner_user_id)->toBe($adult->id);
    expect($device->registered_by_user_id)->toBe($adult->id);
    expect($device->layout)->not->toBeNull();
});

it('registers a kiosk device with no owner', function () {
    $adult = User::factory()->adult()->create();

    Livewire::test(Register::class)
        ->set('email', $adult->email)
        ->set('password', 'password')
        ->set('name', 'Kitchen Wall')
        ->set('kind', DeviceKind::Kiosk->value)
        ->call('register')
        ->assertRedirect('/');

    $device = Device::first();
    expect($device->owner_user_id)->toBeNull();
    expect($device->kind)->toBe(DeviceKind::Kiosk);
});

it('rejects wrong password', function () {
    User::factory()->adult()->create(['email' => 'a@b.c']);

    Livewire::test(Register::class)
        ->set('email', 'a@b.c')
        ->set('password', 'wrong')
        ->set('name', 'X')
        ->set('kind', DeviceKind::Personal->value)
        ->call('register')
        ->assertHasErrors(['email']);

    expect(Device::count())->toBe(0);
});

it('rejects non-adult users', function () {
    User::factory()->kid(pin: '1234')->create(['name' => 'Jake']);
    $adult = User::factory()->adult()->create(['email' => 'mom@x.y']);

    Livewire::test(Register::class)
        ->set('email', 'nope@x.y')
        ->set('password', 'password')
        ->set('name', 'X')
        ->set('kind', DeviceKind::Personal->value)
        ->call('register')
        ->assertHasErrors(['email']);
});
