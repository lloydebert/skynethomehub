<?php

namespace App\Livewire\Setup;

use App\Enums\DashboardPreset;
use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Models\DashboardLayout;
use App\Models\Device;
use App\Models\User;
use App\Services\LayoutPresetService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Wizard extends Component
{
    public int $step = 1;

    public array $firstAdult = [
        'name' => '',
        'email' => '',
        'password' => '',
        'avatar_color' => '#4aa3ff',
        'avatar_emoji' => '🦊',
    ];

    public array $kids = [];

    public string $timezone = 'UTC';

    public array $firstDevice = [
        'name' => '',
        'kind' => DeviceKind::Personal->value,
    ];

    public function mount(): void
    {
        if (User::whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])->exists()) {
            redirect('/');
            return;
        }

        $this->kids = [
            ['name' => '', 'avatar_color' => '#7dd87d', 'avatar_emoji' => '🐶', 'pin' => ''],
        ];
    }

    public function addKid(): void
    {
        $this->kids[] = ['name' => '', 'avatar_color' => '#888888', 'avatar_emoji' => '🐼', 'pin' => ''];
    }

    public function removeKid(int $index): void
    {
        unset($this->kids[$index]);
        $this->kids = array_values($this->kids);
    }

    public function advance(): void
    {
        match ($this->step) {
            1 => $this->validateStep1(),
            2 => null,
            3 => $this->validateKids(),
            4 => $this->validateTimezone(),
            default => null,
        };

        $this->step = min(5, $this->step + 1);
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function finish(SettingsService $settings, LayoutPresetService $presets): void
    {
        // Rewind to the first failing step on validation failure so the error becomes visible.
        $stepValidators = [
            1 => fn () => $this->validateStep1(),
            3 => fn () => $this->validateKids(),
            4 => fn () => $this->validateTimezone(),
            5 => fn () => $this->validateFirstDevice(),
        ];

        foreach ($stepValidators as $stepNumber => $validator) {
            try {
                $validator();
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->step = $stepNumber;
                throw $e;
            }
        }

        $adult = DB::transaction(function () use ($settings) {
            $adult = User::create([
                'name' => $this->firstAdult['name'],
                'role' => UserRole::Adult->value,
                'email' => $this->firstAdult['email'],
                'password' => $this->firstAdult['password'],
                'avatar_color' => $this->firstAdult['avatar_color'],
                'avatar_emoji' => $this->firstAdult['avatar_emoji'],
            ]);

            foreach ($this->kids as $k) {
                if (trim($k['name']) === '') {
                    continue;
                }
                User::create([
                    'name' => $k['name'],
                    'role' => UserRole::Kid->value,
                    'pin' => $k['pin'] !== '' ? $k['pin'] : null,
                    'avatar_color' => $k['avatar_color'],
                    'avatar_emoji' => $k['avatar_emoji'],
                ]);
            }

            $settings->set('timezone', $this->timezone);

            return $adult;
        });

        $kind = DeviceKind::from($this->firstDevice['kind']);

        $device = Device::create([
            'name' => $this->firstDevice['name'],
            'kind' => $kind->value,
            'owner_user_id' => $kind->requiresOwner() ? $adult->id : null,
            'registered_by_user_id' => $adult->id,
            'last_seen_at' => now(),
        ]);

        $preset = DashboardPreset::forKind($kind);
        DashboardLayout::create([
            'device_id' => $device->id,
            'preset' => $preset->value,
            'config' => $presets->configFor($preset),
        ]);

        Auth::login($adult, remember: true);

        Cookie::queue(
            config('skynet.device.cookie_name'),
            Crypt::encryptString(json_encode(['device_id' => $device->id])),
            60 * 24 * config('skynet.device.cookie_days'),
        );

        redirect('/');
    }

    public function render()
    {
        return view('livewire.setup.wizard');
    }

    private function validateStep1(): void
    {
        $this->validate([
            'firstAdult.name' => ['required', 'string', 'max:100'],
            'firstAdult.email' => ['required', 'email', Rule::unique('users', 'email')],
            'firstAdult.password' => ['required', 'string', 'min:8'],
            'firstAdult.avatar_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'firstAdult.avatar_emoji' => ['required', 'string', 'max:16'],
        ]);
    }

    private function validateKids(): void
    {
        $rules = [];
        foreach ($this->kids as $i => $k) {
            $rules["kids.$i.name"] = ['required', 'string', 'max:100'];
            $rules["kids.$i.avatar_color"] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
            $rules["kids.$i.avatar_emoji"] = ['required', 'string', 'max:16'];
            $rules["kids.$i.pin"] = ['nullable', 'digits:4'];
        }
        $filtered = array_filter($this->kids, fn ($k) => trim($k['name']) !== '');
        if ($filtered === []) {
            return;
        }

        $this->validate($rules);
    }

    private function validateTimezone(): void
    {
        $this->validate([
            'timezone' => ['required', 'timezone'],
        ]);
    }

    private function validateFirstDevice(): void
    {
        $this->validate([
            'firstDevice.name' => ['required', 'string', 'max:80'],
            'firstDevice.kind' => ['required', Rule::in(array_column(DeviceKind::cases(), 'value'))],
        ]);
    }
}
