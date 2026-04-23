<?php

use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Livewire\Setup\Wizard;
use App\Models\Device;
use App\Models\User;
use App\Services\SettingsService;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(\Database\Seeders\SystemUserSeeder::class);
    $this->seed(\Database\Seeders\DefaultSettingsSeeder::class);
    $this->seed(\Database\Seeders\EventCategorySeeder::class);
});

it('shows the wizard when no humans exist', function () {
    $this->get('/setup')->assertOk()->assertSeeText('Welcome to SkyNet');
});

it('creates adults, kids, timezone, and first device in one submit', function () {
    Livewire::test(Wizard::class)
        ->set('firstAdult.name', 'Alex')
        ->set('firstAdult.email', 'alex@example.com')
        ->set('firstAdult.password', 'correct-horse-battery')
        ->set('firstAdult.avatar_color', '#4aa3ff')
        ->set('firstAdult.avatar_emoji', '🦊')
        ->call('advance')
        ->call('advance')
        ->set('kids', [
            ['name' => 'Jake',   'avatar_color' => '#7dd87d', 'avatar_emoji' => '🐶', 'pin' => '1234'],
            ['name' => 'Sophie', 'avatar_color' => '#ff9f4a', 'avatar_emoji' => '🐱', 'pin' => '5678'],
            ['name' => 'Emma',   'avatar_color' => '#9f7bff', 'avatar_emoji' => '🐻', 'pin' => ''],
        ])
        ->call('advance')
        ->set('timezone', 'America/Chicago')
        ->call('advance')
        ->set('firstDevice.name', "Alex's phone")
        ->set('firstDevice.kind', DeviceKind::Personal->value)
        ->call('finish')
        ->assertRedirect('/');

    expect(User::where('role', UserRole::Adult->value)->count())->toBe(1);
    expect(User::where('role', UserRole::Kid->value)->count())->toBe(3);

    $alex = User::where('email', 'alex@example.com')->first();
    expect(auth()->user()->id)->toBe($alex->id);

    $emma = User::where('name', 'Emma')->first();
    expect($emma->pin)->toBeNull();

    $jake = User::where('name', 'Jake')->first();
    expect($jake->verifyPin('1234'))->toBeTrue();

    $device = Device::first();
    expect($device->name)->toBe("Alex's phone");
    expect($device->kind)->toBe(DeviceKind::Personal);
    expect($device->owner_user_id)->toBe($alex->id);
    expect($device->layout)->not->toBeNull();

    expect(app(SettingsService::class)->get('timezone'))->toBe('America/Chicago');
});

it('blocks access to /setup after setup is complete', function () {
    User::factory()->adult()->create();

    $this->get('/setup')->assertRedirect('/');
});

it('validates required fields on step 1', function () {
    Livewire::test(Wizard::class)
        ->set('firstAdult.email', 'not-an-email')
        ->call('advance')
        ->assertHasErrors(['firstAdult.name', 'firstAdult.email', 'firstAdult.password']);
});
