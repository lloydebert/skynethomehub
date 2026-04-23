<div class="mx-auto max-w-2xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">Grocery List</h1>

    <div class="mb-6">
        <livewire:grocery.quick-add />
    </div>

    @error('reopen')
        <div class="mb-3 rounded bg-amber-50 px-3 py-2 text-sm text-amber-700">{{ $message }}</div>
    @enderror

    <section aria-label="Open items">
        @forelse($open as $item)
            <label class="flex items-center gap-3 border-b border-gray-100 py-2">
                <input type="checkbox" wire:click="complete({{ $item->id }})" class="h-5 w-5" />
                <span class="flex-1">{{ $item->name }}</span>
                <span class="text-xs text-gray-500">added by {{ $item->addedBy?->name }}</span>
            </label>
        @empty
            <p class="py-4 text-center text-sm text-gray-500">Nothing on the list. Add something above.</p>
        @endforelse
    </section>

    @if($doneToday->isNotEmpty())
        <details class="mt-6" open>
            <summary class="cursor-pointer text-sm font-semibold text-gray-700">Done today ({{ $doneToday->count() }})</summary>
            @foreach($doneToday as $item)
                <label class="flex items-center gap-3 border-b border-gray-50 py-2 text-gray-400 line-through">
                    <input type="checkbox" checked wire:click="reopen({{ $item->id }})" class="h-5 w-5" />
                    <span class="flex-1">{{ $item->name }}</span>
                </label>
            @endforeach
        </details>
    @endif

    <div class="mt-8">
        <button wire:click="toggleHistorical" class="text-sm text-blue-600 hover:underline">
            {{ $showHistorical ? 'Hide' : 'Show' }} older completed items
        </button>
        @if($showHistorical)
            <ul class="mt-3 space-y-1">
                @foreach($historical as $item)
                    <li class="text-sm text-gray-500 line-through">{{ $item->name }} <span class="text-xs">({{ $item->completed_at->diffForHumans() }})</span></li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
