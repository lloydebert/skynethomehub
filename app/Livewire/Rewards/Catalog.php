<?php

namespace App\Livewire\Rewards;

use App\Models\Reward;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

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

    public function deactivate(int $rewardId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        $reward = Reward::findOrFail($rewardId);
        abort_unless(Gate::forUser($actor)->allows('delete', $reward), 403);

        $reward->update(['active' => false]);
        $this->dispatch('rewards:catalog-changed');
    }

    public function render()
    {
        return view('livewire.rewards.catalog', [
            'rewards' => Reward::orderByDesc('active')->orderBy('title')->get(),
        ]);
    }
}
