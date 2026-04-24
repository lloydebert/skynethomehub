<?php

namespace App\Livewire;

use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

class Toasts extends Component
{
    public array $toasts = [];

    #[On('toast')]
    public function push(string $type, string $message): void
    {
        $allowed = ['success', 'info', 'warn', 'error'];
        $this->toasts[] = [
            'id' => (string) Str::uuid(),
            'type' => in_array($type, $allowed, true) ? $type : 'info',
            'message' => $message,
        ];
        if (count($this->toasts) > 5) {
            array_shift($this->toasts);
            $this->toasts = array_values($this->toasts);
        }
    }

    public function dismiss(string $id): void
    {
        $this->toasts = array_values(array_filter(
            $this->toasts,
            fn (array $t) => $t['id'] !== $id,
        ));
    }

    public function render()
    {
        return view('livewire.toasts');
    }
}
