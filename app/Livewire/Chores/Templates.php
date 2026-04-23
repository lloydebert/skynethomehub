<?php

namespace App\Livewire\Chores;

use App\Enums\UserRole;
use App\Models\ChoreTemplate;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Templates extends Component
{
    public array $form = [
        'id' => null,
        'title' => '',
        'description' => '',
        'points' => 5,
        'category' => '',
        'cadence_type' => 'daily',
        'weekly_day' => 'monday',
        'every_n' => 2,
        'assignment_type' => 'fixed',
        'assignment_user_id' => null,
        'rotation' => [],
    ];

    public function edit(int $templateId): void
    {
        $t = ChoreTemplate::findOrFail($templateId);
        $this->form = [
            'id' => $t->id,
            'title' => $t->title,
            'description' => $t->description ?? '',
            'points' => $t->points,
            'category' => $t->category ?? '',
            'cadence_type' => $t->cadence_type->value,
            'weekly_day' => $t->cadence_config['day_of_week'] ?? 'monday',
            'every_n' => $t->cadence_config['n'] ?? 2,
            'assignment_type' => $t->assignment_type->value,
            'assignment_user_id' => $t->assignment_config['user_id'] ?? null,
            'rotation' => $t->assignment_config['rotation'] ?? [],
        ];
    }

    public function resetForm(): void
    {
        $this->form = [
            'id' => null, 'title' => '', 'description' => '', 'points' => 5, 'category' => '',
            'cadence_type' => 'daily', 'weekly_day' => 'monday', 'every_n' => 2,
            'assignment_type' => 'fixed', 'assignment_user_id' => null, 'rotation' => [],
        ];
    }

    public function save(): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('create', ChoreTemplate::class), 403);

        $this->validate([
            'form.title' => ['required', 'string', 'max:120'],
            'form.points' => ['required', 'integer', 'min:1', 'max:1000'],
            'form.cadence_type' => ['required', 'in:daily,weekdays,weekly,every_n_days'],
            'form.assignment_type' => ['required', 'in:fixed,rotation'],
        ]);

        $cadenceConfig = match ($this->form['cadence_type']) {
            'weekly' => ['day_of_week' => $this->form['weekly_day']],
            'every_n_days' => ['n' => (int) $this->form['every_n']],
            default => [],
        };

        $assignmentConfig = match ($this->form['assignment_type']) {
            'fixed' => ['user_id' => (int) $this->form['assignment_user_id']],
            'rotation' => ['rotation' => array_values(array_map('intval', $this->form['rotation']))],
        };

        $data = [
            'title' => $this->form['title'],
            'description' => $this->form['description'] !== '' ? $this->form['description'] : null,
            'points' => (int) $this->form['points'],
            'category' => $this->form['category'] !== '' ? $this->form['category'] : null,
            'cadence_type' => $this->form['cadence_type'],
            'cadence_config' => $cadenceConfig,
            'assignment_type' => $this->form['assignment_type'],
            'assignment_config' => $assignmentConfig,
        ];

        if ($this->form['id']) {
            ChoreTemplate::findOrFail($this->form['id'])->update($data);
        } else {
            ChoreTemplate::create($data + ['active' => true]);
        }

        $this->resetForm();
        $this->dispatch('chores:templates-changed');
    }

    public function deactivate(int $templateId): void
    {
        $template = ChoreTemplate::findOrFail($templateId);
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('delete', $template), 403);

        $template->update(['active' => false]);
        $this->dispatch('chores:templates-changed');
    }

    public function render()
    {
        return view('livewire.chores.templates', [
            'templates' => ChoreTemplate::orderByDesc('active')->orderBy('title')->get(),
            'family' => User::query()
                ->whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])
                ->orderBy('name')->get(),
        ]);
    }
}
