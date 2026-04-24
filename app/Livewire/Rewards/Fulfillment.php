<?php

namespace App\Livewire\Rewards;

use App\Enums\RedemptionStatus;
use App\Events\RewardFulfilled;
use App\Models\RewardRedemption;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Fulfillment extends Component
{
    public function fulfill(int $redemptionId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $r = RewardRedemption::findOrFail($redemptionId);
        abort_unless(Gate::forUser($actor)->allows('fulfill', $r), 403);

        if ($r->status !== RedemptionStatus::Approved) {
            return;
        }

        $r->update(['status' => RedemptionStatus::Fulfilled->value]);

        RewardFulfilled::dispatch($r->id, $r->user_id, $actor->id);
        $this->dispatch('toast', type: 'success', message: 'Marked as fulfilled.');
    }

    public function render()
    {
        return view('livewire.rewards.fulfillment', [
            'approved' => RewardRedemption::with('user', 'reward')
                ->where('status', RedemptionStatus::Approved->value)
                ->orderByDesc('decided_at')
                ->get(),
        ]);
    }
}
