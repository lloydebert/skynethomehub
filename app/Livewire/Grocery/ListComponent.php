<?php

namespace App\Livewire\Grocery;

use App\Events\GroceryItemCompleted;
use App\Events\GroceryItemReopened;
use App\Models\GroceryItem;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.skynet')]
class ListComponent extends Component
{
    public bool $showHistorical = false; // toggles the 24h–30d window

    #[On('grocery:item-added')]
    public function refresh(): void {}

    public function complete(int $itemId): void
    {
        $item = GroceryItem::findOrFail($itemId);
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('complete', $item), 403);

        if ($item->completed_at !== null) {
            return; // idempotent
        }

        $item->update([
            'completed_at' => now(),
            'completed_by_user_id' => $actor->id,
        ]);

        GroceryItemCompleted::dispatch($item->id, $actor->id);
    }

    public function reopen(int $itemId): void
    {
        $item = GroceryItem::findOrFail($itemId);
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('reopen', $item), 403);

        if ($item->completed_at === null) {
            return;
        }

        if ($item->completed_at->lt(now()->subHours((int) config('skynet.grocery.visible_done_hours', 24)))) {
            $this->addError('reopen', 'This item was completed more than 24 hours ago — re-add it instead.');
            return;
        }

        $item->update(['completed_at' => null, 'completed_by_user_id' => null]);

        GroceryItemReopened::dispatch($item->id, $actor->id);
    }

    public function toggleHistorical(): void
    {
        $this->showHistorical = ! $this->showHistorical;
    }

    public function render()
    {
        $visibleHours = (int) config('skynet.grocery.visible_done_hours', 24);
        $archiveDays = (int) config('skynet.grocery.archive_days', 30);

        $open = GroceryItem::query()
            ->whereNull('completed_at')
            ->with('addedBy')
            ->orderByDesc('created_at')
            ->get();

        $doneToday = GroceryItem::query()
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', now()->subHours($visibleHours))
            ->with('addedBy', 'completedBy')
            ->orderByDesc('completed_at')
            ->get();

        $historical = $this->showHistorical
            ? GroceryItem::query()
                ->whereNotNull('completed_at')
                ->where('completed_at', '<', now()->subHours($visibleHours))
                ->where('completed_at', '>=', now()->subDays($archiveDays))
                ->with('addedBy', 'completedBy')
                ->orderByDesc('completed_at')
                ->get()
            : collect();

        return view('livewire.grocery.list', [
            'open' => $open,
            'doneToday' => $doneToday,
            'historical' => $historical,
        ]);
    }
}
