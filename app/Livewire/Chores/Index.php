<?php

namespace App\Livewire\Chores;

use App\Models\Chore;
use App\Models\User;
use App\Services\ChoreCompletion;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Index extends Component
{
    public ?int $filterUserId = null; // null = everyone

    #[On('chores:changed')]
    public function refresh(): void {}

    public function complete(int $choreId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $chore = Chore::findOrFail($choreId);
        try {
            app(ChoreCompletion::class)->complete($chore, $actor);
        } catch (AuthorizationException) {
            abort(403);
        }

        $this->dispatch('chores:changed');
    }

    public function uncomplete(int $choreId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $chore = Chore::findOrFail($choreId);
        try {
            app(ChoreCompletion::class)->uncomplete($chore, $actor);
        } catch (AuthorizationException) {
            abort(403);
        }

        $this->dispatch('chores:changed');
    }

    public function render()
    {
        $now = now();
        $windowEnd = now()->endOfDay()->addDays((int) config('skynet.chores.generation_window_days', 7) - 1);

        $all = Chore::query()
            ->whereBetween('due_at', [$now->copy()->startOfDay()->subDay(), $windowEnd])
            ->orWhereNull('completed_at')
            ->with('assignee', 'completedBy')
            ->orderBy('due_at')
            ->get();

        $overdue = $all->filter(fn ($c) => $c->isOverdue())->values();
        $upcoming = $all->filter(fn ($c) => ! $c->isOverdue())->groupBy(fn ($c) => $c->due_at->toDateString())->sortKeys();

        return view('livewire.chores.index', [
            'overdue' => $overdue,
            'upcoming' => $upcoming,
            'family' => User::query()->whereIn('role', ['adult', 'kid'])->orderBy('name')->get(),
        ]);
    }
}
