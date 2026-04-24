<?php

use App\Enums\DashboardPreset;
use App\Enums\DeviceKind;
use App\Services\LayoutPresetService;

it('returns a non-empty config for every preset', function () {
    $svc = new LayoutPresetService();

    foreach (DashboardPreset::cases() as $preset) {
        if ($preset === DashboardPreset::Custom) {
            continue;
        }

        $cfg = $svc->configFor($preset);
        expect($cfg)->toBeArray()->not->toBeEmpty();

        foreach ($cfg as $entry) {
            expect($entry)->toHaveKey('widget');
        }
    }
});

it('kiosk preset includes avatar_strip and grocery_peek', function () {
    $svc = new LayoutPresetService();
    $widgets = collect($svc->configFor(DashboardPreset::KioskDefault))->pluck('widget');
    expect($widgets)->toContain('avatar_strip');
    expect($widgets)->toContain('grocery_peek');
});

it('maps device kind to preset correctly', function () {
    expect(DashboardPreset::forKind(DeviceKind::Kiosk))->toBe(DashboardPreset::KioskDefault);
    expect(DashboardPreset::forKind(DeviceKind::Personal))->toBe(DashboardPreset::PersonalDefault);
    expect(DashboardPreset::forKind(DeviceKind::TabletPersonal))->toBe(DashboardPreset::TabletDefault);
});
