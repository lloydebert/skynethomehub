<?php

namespace App\Livewire\Calendar;

use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Index extends Component
{
    public bool $formOpen = false;
    public ?int $editingEventId = null;

    public function openNew(): void
    {
        $this->editingEventId = null;
        $this->formOpen = true;
    }

    #[On('calendar:edit-event')]
    public function openEdit(int $eventId): void
    {
        $this->editingEventId = $eventId;
        $this->formOpen = true;
    }

    #[On('calendar:close-form')]
    #[On('calendar:changed')]
    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingEventId = null;
    }

    public function render()
    {
        return view('livewire.calendar.index');
    }
}
