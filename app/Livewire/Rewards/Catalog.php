<?php

namespace App\Livewire\Rewards;

use App\Enums\RedemptionStatus;
use App\Events\RewardRequested;
use App\Exceptions\PinRequiredException;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Services\KioskPinGate;
use App\Services\PointsLedger;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Catalog extends Component
{
    public array $form = [
        'id' => null, 'title' => '', 'description' => '', 'cost_points' => 10,
    ];

    public function edit(int $rewardId): void
    {
        $r = Reward::findOrFail($rewardId);
        $this->form = [
            'id' => $r->id,
            'title' => $r->title,
            'description' => $r->description ?? '',
            'cost_points' => $r->cost_points,
        ];
    }

    public function resetForm(): void
    {
        $this->form = ['id' => null, 'title' => '', 'description' => '', 'cost_points' => 10];
    }

    public function save(): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('create', Reward::class), 403);

        $this->validate([
            'form.title' => ['required', 'string', 'max:120'],
            'form.cost_points' => ['required', 'integer', 'min:1'],
        ]);

        $data = [
            'title' => $this->form['title'],
            'description' => $this->form['description'] !== '' ? $this->form['description'] : null,
            'cost_points' => (int) $this->form['cost_points'],
        ];

        if ($this->form['id']) {
            Reward::findOrFail($this->form['id'])->update($data);
        } else {
            Reward::create($data + ['active' => true]);
        }

        $this->resetForm();
        $this->dispatch('rewards:catalog-changed');
    }

    public function request(int $rewardId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $reward = Reward::findOrFail($rewardId);
        abort_unless(
            Gate::forUser($actor)->allows('request-reward', [$reward, $actor]),
            403
        );

        try {
            app(KioskPinGate::class)->ensure('reward.request');
        } catch (PinRequiredException) {
            $this->dispatch('kiosk:pin-required',
                action: 'reward.request',
                payload: ['rewardId' => $rewardId]);
            return;
        }

        if (! $reward->active) {
            $this->addError('request', 'This reward is not available.');
            return;
        }

        $ledger = app(PointsLedger::class);
        if ($ledger->available($actor) < $reward->cost_points) {
            $this->addError('request', 'Not enough points available to request this reward.');
            return;
        }

        $redemption = RewardRedemption::create([
            'user_id' => $actor->id,
            'reward_id' => $reward->id,
            'status' => RedemptionStatus::Requested->value,
            'requested_at' => now(),
        ]);

        RewardRequested::dispatch($redemption->id, $actor->id, $reward->id);

        $this->dispatch('rewards:request-submitted');
        $this->dispatch('toast', type: 'success', message: 'Request sent for approval.');
    }

    public function deactivate(int $rewardId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        $reward = Reward::findOrFail($rewardId);
        abort_unless(Gate::forUser($actor)->allows('delete', $reward), 403);

        $reward->update(['active' => false]);
        $this->dispatch('rewards:catalog-changed');
    }

    #[On('kiosk:pin-cleared')]
    public function onPinCleared(string $action, array $payload = [], ?int $userId = null): void
    {
        if ($action !== 'reward.request') {
            return;
        }
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        if ($userId === null || $actor === null || $actor->id !== $userId) {
            return;
        }
        $rewardId = $payload['rewardId'] ?? null;
        if (! is_int($rewardId)) {
            return;
        }
        $this->request($rewardId);
    }

    public function render()
    {
        return view('livewire.rewards.catalog', [
            'rewards' => Reward::orderByDesc('active')->orderBy('title')->get(),
        ]);
    }
}
