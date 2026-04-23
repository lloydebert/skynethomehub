<div class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-4">
    <h3 class="mb-2 text-sm font-semibold">Give or remove points</h3>
    <div class="space-y-3">
        <label class="block">
            <span class="text-sm">User</span>
            <select wire:model="targetUserId" class="mt-1 w-full rounded border-gray-300">
                <option value="">—</option>
                @foreach($family as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
            @error('targetUserId') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm">Delta (+ earn / − penalty)</span>
            <input type="number" wire:model="delta" class="mt-1 w-full rounded border-gray-300" />
            @error('delta') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm">Note (required)</span>
            <input wire:model="note" class="mt-1 w-full rounded border-gray-300" placeholder="Why?" />
            @error('note') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
    </div>
    <div class="mt-3 flex gap-2">
        <button wire:click="save" class="rounded bg-blue-600 px-3 py-1 text-white">Apply</button>
    </div>
</div>
