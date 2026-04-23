<?php

namespace Database\Factories;

use App\Enums\RedemptionStatus;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RewardRedemptionFactory extends Factory
{
    protected $model = RewardRedemption::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->kid(),
            'reward_id' => Reward::factory(),
            'status' => RedemptionStatus::Requested->value,
            'requested_at' => now(),
            'decided_at' => null,
            'decided_by_user_id' => null,
            'note' => null,
        ];
    }

    public function approved(?User $by = null): static
    {
        return $this->state(fn () => [
            'status' => RedemptionStatus::Approved->value,
            'decided_at' => now(),
            'decided_by_user_id' => $by?->id ?? User::factory()->adult(),
        ]);
    }

    public function fulfilled(?User $by = null): static
    {
        return $this->state(fn () => [
            'status' => RedemptionStatus::Fulfilled->value,
            'decided_at' => now(),
            'decided_by_user_id' => $by?->id ?? User::factory()->adult(),
        ]);
    }
}
