<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\DefaultSettingsSeeder;
use Database\Seeders\SystemUserSeeder;

it('seeds expected household settings with defaults', function () {
    $this->seed(DefaultSettingsSeeder::class);
    $svc = app(SettingsService::class);

    expect($svc->bool('grocery.kids_can_add'))->toBeTrue();
    expect($svc->bool('calendar.kids_can_create_events'))->toBeFalse();
    expect($svc->bool('chores.kids_can_request_rewards'))->toBeTrue();
    expect($svc->bool('dashboard.show_overdue_publicly'))->toBeTrue();
    expect($svc->get('kiosk.acting_user_idle_timeout_seconds'))->toBe(300);
    expect($svc->bool('kiosk.require_pin_for_sensitive_actions'))->toBeTrue();
    expect($svc->get('timezone'))->toBe('UTC');
});

it('seeds the Unassigned system user exactly once', function () {
    $this->seed(SystemUserSeeder::class);
    $this->seed(SystemUserSeeder::class);

    $count = User::where('role', UserRole::System->value)->count();
    expect($count)->toBe(1);

    $u = User::where('role', UserRole::System->value)->first();
    expect($u->name)->toBe('Unassigned');
    expect($u->email)->toBeNull();
});
