<div class="mx-auto max-w-3xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">Rewards</h1>

    @auth
        @if(auth()->user()->role->value === 'adult')
            <div class="mb-6 rounded border border-gray-200 bg-white p-4">
                <h2 class="mb-2 text-sm font-semibold">{{ $form['id'] ? 'Edit reward' : 'New reward' }}</h2>
                <div class="grid grid-cols-2 gap-3">
                    <label class="block col-span-2">
                        <span class="text-sm">Title</span>
                        <input wire:model="form.title" class="mt-1 w-full rounded border-gray-300" />
                        @error('form.title') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="block col-span-2">
                        <span class="text-sm">Description</span>
                        <textarea wire:model="form.description" rows="2" class="mt-1 w-full rounded border-gray-300"></textarea>
                    </label>
                    <label class="block">
                        <span class="text-sm">Cost (points)</span>
                        <input type="number" wire:model="form.cost_points" class="mt-1 w-full rounded border-gray-300" />
                    </label>
                </div>
                <div class="mt-3 flex gap-2">
                    <button wire:click="save" class="rounded bg-blue-600 px-3 py-1 text-white">{{ $form['id'] ? 'Update' : 'Create' }}</button>
                    @if($form['id']) <button wire:click="resetForm" class="rounded border border-gray-300 px-3 py-1">Cancel</button> @endif
                </div>
            </div>
        @endif
    @endauth

    <section>
        <h2 class="mb-2 text-lg font-semibold">Catalog</h2>
        @forelse($rewards as $r)
            <div class="flex items-center justify-between border-b border-gray-100 py-2 {{ $r->active ? '' : 'opacity-50' }}">
                <div>
                    <div class="font-medium">{{ $r->title }} <span class="text-sm text-gray-500">({{ $r->cost_points }}pt)</span></div>
                    @if($r->description) <div class="text-xs text-gray-500">{{ $r->description }}</div> @endif
                </div>
                @auth
                    @if(auth()->user()->role->value === 'adult')
                        <div class="flex gap-2">
                            <button wire:click="edit({{ $r->id }})" class="text-sm text-blue-600">Edit</button>
                            @if($r->active)
                                <button wire:click="deactivate({{ $r->id }})" class="text-sm text-red-600">Deactivate</button>
                            @endif
                        </div>
                    @endif
                @endauth
                @if(! auth()->user() || auth()->user()->role->value !== 'adult')
                    @php
                        $actor = request()->attributes->get('acting_user') ?? auth()->user();
                        $available = $actor ? app(\App\Services\PointsLedger::class)->available($actor) : 0;
                    @endphp
                    <div class="flex items-center gap-3">
                        <span class="text-sm text-gray-500">Balance: {{ $available }}</span>
                        <button
                            wire:click="request({{ $r->id }})"
                            class="rounded bg-purple-600 px-3 py-1 text-white disabled:opacity-50"
                            @disabled(! $r->active || $available < $r->cost_points)
                        >Request</button>
                    </div>
                @endif
            </div>
            @error('request') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        @empty
            <p class="py-4 text-sm text-gray-500">No rewards yet.</p>
        @endforelse
    </section>
</div>
