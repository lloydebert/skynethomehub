<?php

namespace App\Livewire\Rewards;

use App\Enums\LedgerReason;
use App\Enums\RedemptionStatus;
use App\Events\RewardDecided;
use App\Events\RewardFulfilled;
use App\Models\RewardRedemption;
use App\Services\PointsLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Approvals extends Component
{
    #[On('rewards:request-submitted')]
    public function refresh(): void {}

    public function approve(int $redemptionId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $r = RewardRedemption::with('reward', 'user')->findOrFail($redemptionId);
        abort_unless(Gate::forUser($actor)->allows('decide', $r), 403);

        if ($r->status !== RedemptionStatus::Requested) {
            $this->addError('approve', 'This redemption has already been decided.');
            return;
        }

        $ledger = app(PointsLedger::class);

        try {
            DB::transaction(function () use ($r, $actor, $ledger) {
                // At approve time, the debit we're about to write actualizes the spend.
                // The right race-safe check is simply: is there enough actual balance to cover this cost?
                // Prior reservations from OTHER pending requests should NOT block this approval —
                // they are claims; if two reqs race for the same balance, the first approver wins.
                if ($ledger->balance($r->user) < $r->reward->cost_points) {
                    throw new \RuntimeException('Balance changed.');
                }

                $r->update([
                    'status' => RedemptionStatus::Approved->value,
                    'decided_at' => now(),
                    'decided_by_user_id' => $actor->id,
                ]);
                $ledger->debit($r->user, $r->reward->cost_points, LedgerReason::RewardRedeemed, $r->id);
            });
        } catch (\RuntimeException $e) {
            $this->addError('approve', 'Balance changed — can no longer afford this. Deny instead.');
            $this->dispatch('toast', type: 'error', message: 'Balance changed — can no longer afford this.');
            return;
        }

        RewardDecided::dispatch($r->id, 'approved', $actor->id);
        $this->dispatch('toast', type: 'success', message: 'Request approved.');
    }

    public function deny(int $redemptionId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $r = RewardRedemption::findOrFail($redemptionId);
        abort_unless(Gate::forUser($actor)->allows('decide', $r), 403);

        if ($r->status !== RedemptionStatus::Requested) {
            return;
        }

        $r->update([
            'status' => RedemptionStatus::Denied->value,
            'decided_at' => now(),
            'decided_by_user_id' => $actor->id,
        ]);

        RewardDecided::dispatch($r->id, 'denied', $actor->id);
        $this->dispatch('toast', type: 'info', message: 'Request denied.');
    }

    public function approveAndFulfill(int $redemptionId): void
    {
        $this->approve($redemptionId);

        $r = RewardRedemption::find($redemptionId);
        if (! $r || $r->status !== RedemptionStatus::Approved) {
            return;
        }

        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        $r->update(['status' => RedemptionStatus::Fulfilled->value]);
        RewardFulfilled::dispatch($r->id, $r->user_id, $actor->id);

        $this->dispatch('toast', type: 'success', message: 'Marked as fulfilled.');
    }

    public function render()
    {
        return view('livewire.rewards.approvals', [
            'pending' => RewardRedemption::with('user', 'reward')
                ->where('status', RedemptionStatus::Requested->value)
                ->orderByDesc('requested_at')
                ->get(),
        ]);
    }
}
