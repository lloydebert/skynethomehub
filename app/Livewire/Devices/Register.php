<?php

namespace App\Livewire\Devices;

use App\Enums\DashboardPreset;
use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Models\DashboardLayout;
use App\Models\Device;
use App\Models\User;
use App\Services\LayoutPresetService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Register extends Component
{
    public string $email = '';
    public string $password = '';
    public string $name = '';
    public string $kind = DeviceKind::Personal->value;

    public function register(LayoutPresetService $presets): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'name' => ['required', 'string', 'max:80'],
            'kind' => ['required', Rule::in(array_column(DeviceKind::cases(), 'value'))],
        ]);

        $user = User::where('email', $this->email)
            ->where('role', UserRole::Adult->value)
            ->first();

        if ($user === null || ! Hash::check($this->password, $user->password)) {
            $this->addError('email', 'Email or password is incorrect.');
            return;
        }

        $kind = DeviceKind::from($this->kind);

        $device = Device::create([
            'name' => $this->name,
            'kind' => $kind->value,
            'owner_user_id' => $kind->requiresOwner() ? $user->id : null,
            'registered_by_user_id' => $user->id,
            'last_seen_at' => now(),
        ]);

        $preset = DashboardPreset::forKind($kind);
        DashboardLayout::create([
            'device_id' => $device->id,
            'preset' => $preset->value,
            'config' => $presets->configFor($preset),
        ]);

        if (! Auth::check() && $kind->requiresOwner() && $device->owner_user_id === $user->id) {
            Auth::login($user, remember: true);
        }

        Cookie::queue(
            config('skynet.device.cookie_name'),
            Crypt::encryptString(json_encode(['device_id' => $device->id])),
            60 * 24 * config('skynet.device.cookie_days'),
        );

        redirect('/');
    }

    public function render()
    {
        return view('livewire.devices.register');
    }
}
