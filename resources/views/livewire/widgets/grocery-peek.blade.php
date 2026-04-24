<a href="{{ route('grocery.index') }}"
   class="block rounded-xl bg-white shadow-sm border border-gray-200 p-4 hover:shadow-md transition">
    <div class="flex items-baseline justify-between">
        <h3 class="font-semibold text-gray-800">Grocery</h3>
        <span class="text-xs text-gray-400">peek</span>
    </div>

    @if ($this->items->isEmpty())
        <p class="mt-3 text-sm text-gray-500">Grocery list is clear.</p>
    @else
        <ul class="mt-3 space-y-1 text-sm text-gray-700">
            @foreach ($this->items as $item)
                <li class="flex items-center gap-2" wire:key="peek-{{ $item->id }}">
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                    <span class="truncate">{{ $item->name }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</a>
