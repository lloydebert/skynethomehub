<?php

namespace Database\Factories;

use App\Enums\DeviceKind;
use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeviceFactory extends Factory
{
    protected $model = Device::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true) . ' Device',
            'kind' => DeviceKind::Personal->value,
            'owner_user_id' => User::factory()->adult(),
            'registered_by_user_id' => User::factory()->adult(),
            'last_seen_at' => null,
        ];
    }

    public function kiosk(?User $registeredBy = null): static
    {
        return $this->state(fn () => [
            'name' => 'Kitchen Wall',
            'kind' => DeviceKind::Kiosk->value,
            'owner_user_id' => null,
            'registered_by_user_id' => $registeredBy?->id ?? User::factory()->adult(),
        ]);
    }

    public function personal(?User $owner = null): static
    {
        $owner = $owner ?? User::factory()->adult()->create();
        return $this->state(fn () => [
            'name' => "{$owner->name}'s phone",
            'kind' => DeviceKind::Personal->value,
            'owner_user_id' => $owner->id,
            'registered_by_user_id' => $owner->id,
        ]);
    }

    public function tabletPersonal(): static
    {
        return $this->state(fn () => [
            'kind' => DeviceKind::TabletPersonal->value,
        ]);
    }
}
