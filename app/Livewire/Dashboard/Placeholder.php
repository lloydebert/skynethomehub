<?php

namespace App\Livewire\Dashboard;

use App\Enums\DeviceKind;
use App\Models\Device;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Placeholder extends Component
{
    public Device $device;
    public ?User $actingUser = null;

    public function mount(): void
    {
        $this->device = request()->attributes->get('skynet_device');
        $this->actingUser = request()->attributes->get('acting_user');
    }

    public function render()
    {
        return view('livewire.dashboard.placeholder');
    }
}
