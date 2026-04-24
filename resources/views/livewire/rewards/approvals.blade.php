<div class="mx-auto max-w-3xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">Reward approvals</h1>

    @error('approve') <div class="mb-3 rounded bg-amber-50 px-3 py-2 text-sm text-amber-700">{{ $message }}</div> @enderror

    @forelse($pending as $r)
        <div class="mb-3 rounded border border-gray-200 bg-white p-3">
            <div class="flex items-center justify-between">
                <div>
                    <div class="font-medium">
                        {{ $r->user->avatar_emoji }} {{ $r->user->name }} wants
                        <em>{{ $r->reward->title }}</em>
                        <span class="text-sm text-gray-500">({{ $r->reward->cost_points }}pt)</span>
                    </div>
                    <div class="text-xs text-gray-500">requested {{ $r->requested_at->diffForHumans() }}</div>
                </div>
                <div class="flex gap-2">
                    <button wire:click="approveAndFulfill({{ $r->id }})" dusk="approve-fulfill-{{ $r->id }}" class="rounded bg-green-600 px-3 py-1 text-white">Approve &amp; fulfill</button>
                    <button wire:click="approve({{ $r->id }})" dusk="approve-{{ $r->id }}" class="rounded border border-green-600 px-3 py-1 text-green-700">Approve</button>
                    <button wire:click="deny({{ $r->id }})" dusk="deny-{{ $r->id }}" class="rounded border border-red-600 px-3 py-1 text-red-700">Deny</button>
                </div>
            </div>
        </div>
    @empty
        <p class="py-8 text-center text-gray-500">No pending requests.</p>
    @endforelse
</div>
