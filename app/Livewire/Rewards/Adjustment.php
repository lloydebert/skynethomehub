<?php

namespace App\Livewire\Rewards;

use App\Enums\UserRole;
use App\Events\PointsAdjusted;
use App\Models\User;
use App\Services\PointsLedger;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Adjustment extends Component
{
    public ?int $targetUserId = null;
    public int $delta = 0;
    public string $note = '';

    public function save(): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $target = User::findOrFail($this->targetUserId);
        abort_unless(Gate::forUser($actor)->allows('adjust-points', $target), 403);

        $this->validate([
            'targetUserId' => ['required', 'exists:users,id'],
            'delta' => ['required', 'integer', 'not_in:0'],
            'note' => ['required', 'string', 'max:500'],
        ]);

        app(PointsLedger::class)->adjust($target, $this->delta, $this->note, $actor->id);

        PointsAdjusted::dispatch($target->id, $this->delta, $this->note, $actor->id);

        $this->reset(['targetUserId', 'delta', 'note']);
        $this->dispatch('adjustment:saved');
        $this->dispatch('toast', type: 'success', message: 'Points adjusted.');
    }

    public function render()
    {
        return view('livewire.rewards.adjustment', [
            'family' => User::query()
                ->whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])
                ->orderBy('name')->get(),
        ]);
    }
}
