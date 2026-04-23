<?php

namespace App\Livewire\Chores;

use App\Enums\UserRole;
use App\Events\ChoreAdded;
use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class AdHocForm extends Component
{
    public string $title = '';
    public int $points = 5;
    public ?int $assigneeId = null;
    public string $dueDate = '';
    public string $dueTime = '';

    public function mount(): void
    {
        $this->dueDate = now()->toDateString();
    }

    public function save(): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('create', ChoreTemplate::class), 403);

        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'points' => ['required', 'integer', 'min:1'],
            'assigneeId' => ['required', 'exists:users,id'],
            'dueDate' => ['required', 'date'],
            'dueTime' => ['nullable', 'date_format:H:i'],
        ]);

        $dueAt = $this->dueTime
            ? Carbon::parse("{$this->dueDate} {$this->dueTime}")
            : Carbon::parse($this->dueDate)->endOfDay();

        $chore = Chore::create([
            'chore_template_id' => null,
            'title' => $this->title,
            'points' => $this->points,
            'assigned_user_id' => $this->assigneeId,
            'due_at' => $dueAt,
        ]);

        ChoreAdded::dispatch($chore->id, $chore->assigned_user_id, $chore->due_at, 'ad_hoc');

        $this->reset(['title']);
        $this->points = 5;
        $this->dispatch('chores:changed');
    }

    public function render()
    {
        return view('livewire.chores.ad-hoc-form', [
            'family' => User::query()
                ->whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])
                ->orderBy('name')->get(),
        ]);
    }
}
