<div class="mx-auto max-w-3xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">To be fulfilled</h1>

    @forelse($approved as $r)
        <div class="mb-2 flex items-center justify-between border-b border-gray-100 py-2">
            <div>
                <div class="font-medium">{{ $r->user->name }} — {{ $r->reward->title }}</div>
                <div class="text-xs text-gray-500">approved {{ $r->decided_at?->diffForHumans() }}</div>
            </div>
            <button wire:click="fulfill({{ $r->id }})" class="rounded bg-green-600 px-3 py-1 text-white">Mark fulfilled</button>
        </div>
    @empty
        <p class="py-8 text-center text-gray-500">Nothing waiting to be fulfilled.</p>
    @endforelse
</div>
