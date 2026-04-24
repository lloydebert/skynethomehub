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
                ['widget' => 'avatar_strip'],
                ['widget' => 'grocery_peek', 'size' => 'small', 'limit' => 8],
                ['widget' => 'today_events', 'size' => 'large'],
                ['widget' => 'family_chores', 'size' => 'medium'],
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
