<div class="w-full">
    <div class="relative">
        <input
            type="text"
            wire:model.live.debounce.200ms="input"
            wire:keydown.enter.prevent="submit"
            @focus="$wire.dropdownOpen = true"
            placeholder="Add something to the list…"
            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
            aria-label="Grocery item name"
        />

        @if($dropdownOpen && $this->suggestions->isNotEmpty())
            <div class="absolute left-0 right-0 mt-1 max-h-60 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg z-10">
                @foreach($this->suggestions as $s)
                    <button
                        type="button"
                        wire:click="pickSuggestion('{{ addslashes($s['name']) }}')"
                        class="block w-full px-4 py-2 text-left hover:bg-gray-100"
                    >
                        {{ $s['name'] }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <div class="mt-2 flex items-center gap-2">
        <button
            wire:click="submit"
            class="rounded bg-blue-600 px-3 py-1 text-white hover:bg-blue-700 disabled:opacity-50"
        >Add</button>

        @if($dupMessage !== '')
            <span class="text-sm text-amber-600" wire:remove.after="2000">{{ $dupMessage }}</span>
        @endif
    </div>
</div>
