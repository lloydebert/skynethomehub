<?php

namespace App\Livewire\Widgets;

use App\Models\GroceryItem;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class GroceryPeek extends Component
{
    public string $size = 'small';
    public int $limit = 8;

    #[Computed]
    public function items(): Collection
    {
        return GroceryItem::query()
            ->whereNull('completed_at')
            ->orderByDesc('created_at')
            ->limit($this->limit)
            ->get(['id', 'name', 'added_by_user_id']);
    }

    #[On('echo:household,GroceryItemAdded')]
    #[On('echo:household,GroceryItemCompleted')]
    #[On('echo:household,GroceryItemReopened')]
    public function onGroceryChanged(): void
    {
        unset($this->items);
    }

    public function render()
    {
        return view('livewire.widgets.grocery-peek');
    }
}
