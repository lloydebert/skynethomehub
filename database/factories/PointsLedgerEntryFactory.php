<?php

namespace Database\Factories;

use App\Enums\LedgerReason;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PointsLedgerEntryFactory extends Factory
{
    protected $model = PointsLedgerEntry::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->kid(),
            'delta' => 5,
            'reason' => LedgerReason::ChoreCompleted->value,
            'reference_id' => null,
            'note' => null,
        ];
    }

    public function credit(int $amount, LedgerReason $reason = LedgerReason::ChoreCompleted): static
    {
        return $this->state(fn () => ['delta' => abs($amount), 'reason' => $reason->value]);
    }

    public function debit(int $amount, LedgerReason $reason = LedgerReason::RewardRedeemed): static
    {
        return $this->state(fn () => ['delta' => -abs($amount), 'reason' => $reason->value]);
    }
}
