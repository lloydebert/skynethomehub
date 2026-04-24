<?php

namespace App\Livewire\Dashboard;

use App\Enums\DeviceKind;
use App\Models\Device;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Index extends Component
{
    public Device $device;
    public ?User $actingUser = null;
    public string $preset = 'personal';
    public array $widgetSlots = [];

    public function mount(): void
    {
        $this->device = request()->attributes->get('skynet_device');
        $this->actingUser = request()->attributes->get('acting_user');

        $this->preset = match ($this->device->kind) {
            DeviceKind::Kiosk => 'kiosk',
            DeviceKind::TabletPersonal => 'tablet_personal',
            default => 'personal',
        };

        $layout = $this->device->layout;
        $this->widgetSlots = $layout?->config ?? [];
    }

    public function render()
    {
        return view('livewire.dashboard.index');
    }
}
