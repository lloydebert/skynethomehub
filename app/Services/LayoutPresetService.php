<?php

namespace App\Services;

use App\Enums\DashboardPreset;

class LayoutPresetService
{
    /**
     * Returns the widget list for a preset.
     * In 1A, every preset contains only the `placeholder` widget —
     * the real widget vocabulary lands in plan 1C.
     */
    public function configFor(DashboardPreset $preset): array
    {
        return match ($preset) {
            DashboardPreset::KioskDefault => [
                ['widget' => 'placeholder', 'label' => 'Kitchen Kiosk'],
                ['widget' => 'avatar_strip'],
            ],
            DashboardPreset::PersonalDefault => [
                ['widget' => 'placeholder', 'label' => 'Personal'],
            ],
            DashboardPreset::TabletDefault => [
                ['widget' => 'placeholder', 'label' => 'Tablet'],
            ],
            DashboardPreset::Custom => [],
        };
    }
}
