<?php

namespace App\Livewire\Grocery;

use App\Events\GroceryItemAdded;
use App\Models\GroceryItem;
use App\Services\GroceryAutocomplete;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

class QuickAdd extends Component
{
    public string $input = '';
    public string $dupMessage = '';
    public bool $dropdownOpen = false;

    public function updatedInput(): void
    {
        $this->dupMessage = '';
        $this->dropdownOpen = true;
    }

    #[Computed(persist: false)]
    public function suggestions()
    {
        return app(GroceryAutocomplete::class)->suggest($this->input);
    }

    public function pickSuggestion(string $name): void
    {
        $this->input = $name;
        $this->submit();
    }

    public function submit(): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('create', GroceryItem::class), 403);

        $name = trim(preg_replace('/\s+/', ' ', $this->input));
        if ($name === '') {
            return;
        }

        $dup = GroceryItem::query()
            ->whereNull('completed_at')
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->exists();

        if ($dup) {
            $this->input = '';
            $this->dupMessage = 'Already on the list.';
            $this->dropdownOpen = false;
            $this->dispatch('toast', type: 'warn', message: 'Already on the list.');
            return;
        }

        $item = GroceryItem::create([
            'name' => $name,
            'added_by_user_id' => $actor->id,
        ]);

        GroceryItemAdded::dispatch($item->id, $item->name, $actor->id);

        $this->input = '';
        $this->dupMessage = '';
        $this->dropdownOpen = false;

        $this->dispatch('grocery:item-added');
    }

    public function render()
    {
        return view('livewire.grocery.quick-add');
    }
}
