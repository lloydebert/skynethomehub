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

it('returns the placeholder widget for every preset in 1A', function () {
    $svc = new LayoutPresetService();
    foreach ([DashboardPreset::KioskDefault, DashboardPreset::PersonalDefault, DashboardPreset::TabletDefault] as $p) {
        $widgets = collect($svc->configFor($p))->pluck('widget');
        expect($widgets)->toContain('placeholder');
    }
});

it('maps device kind to preset correctly', function () {
    expect(DashboardPreset::forKind(DeviceKind::Kiosk))->toBe(DashboardPreset::KioskDefault);
    expect(DashboardPreset::forKind(DeviceKind::Personal))->toBe(DashboardPreset::PersonalDefault);
    expect(DashboardPreset::forKind(DeviceKind::TabletPersonal))->toBe(DashboardPreset::TabletDefault);
});
