<?php

namespace App\Services;

use App\Enums\LedgerReason;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PointsLedger
{
    public function credit(User $user, int $points, LedgerReason $reason, ?int $referenceId = null, ?string $note = null): PointsLedgerEntry
    {
        if ($points <= 0) {
            throw new \InvalidArgumentException('credit() requires a positive integer.');
        }

        return $this->write($user, $points, $reason, $referenceId, $note);
    }

    public function debit(User $user, int $points, LedgerReason $reason, ?int $referenceId = null, ?string $note = null): PointsLedgerEntry
    {
        if ($points <= 0) {
            throw new \InvalidArgumentException('debit() requires a positive integer.');
        }

        return $this->write($user, -$points, $reason, $referenceId, $note);
    }

    public function adjust(User $user, int $delta, string $note, ?int $adjustedByUserId = null): PointsLedgerEntry
    {
        if ($delta === 0) {
            throw new \InvalidArgumentException('adjust() delta must be non-zero.');
        }
        if (trim($note) === '') {
            throw new \InvalidArgumentException('adjust() requires a note.');
        }

        return $this->write($user, $delta, LedgerReason::Adjustment, $adjustedByUserId, $note);
    }

    public function balance(User $user): int
    {
        return (int) PointsLedgerEntry::where('user_id', $user->id)->sum('delta');
    }

    public function reserved(User $user): int
    {
        // reward_redemptions table lands in Task 3.17; return 0 until it exists.
        if (! Schema::hasTable('reward_redemptions')) {
            return 0;
        }

        return (int) DB::table('reward_redemptions')
            ->join('rewards', 'reward_redemptions.reward_id', '=', 'rewards.id')
            ->where('reward_redemptions.user_id', $user->id)
            ->where('reward_redemptions.status', 'requested')
            ->sum('rewards.cost_points');
    }

    public function available(User $user): int
    {
        return $this->balance($user) - $this->reserved($user);
    }

    private function write(User $user, int $delta, LedgerReason $reason, ?int $referenceId, ?string $note): PointsLedgerEntry
    {
        return PointsLedgerEntry::create([
            'user_id' => $user->id,
            'delta' => $delta,
            'reason' => $reason->value,
            'reference_id' => $referenceId,
            'note' => $note,
        ]);
    }
}
