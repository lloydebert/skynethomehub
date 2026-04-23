<div class="rounded border border-gray-200 bg-white p-4">
    <h3 class="mb-2 text-sm font-semibold">New one-off chore</h3>
    <div class="grid grid-cols-2 gap-3">
        <label class="col-span-2 block">
            <span class="text-sm">Title</span>
            <input wire:model="title" class="mt-1 w-full rounded border-gray-300" />
            @error('title') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm">Points</span>
            <input type="number" min="1" wire:model="points" class="mt-1 w-full rounded border-gray-300" />
        </label>
        <label class="block">
            <span class="text-sm">Assign to</span>
            <select wire:model="assigneeId" class="mt-1 w-full rounded border-gray-300">
                <option value="">—</option>
                @foreach($family as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
            @error('assigneeId') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm">Due date</span>
            <input type="date" wire:model="dueDate" class="mt-1 w-full rounded border-gray-300" />
        </label>
        <label class="block">
            <span class="text-sm">Due time (optional)</span>
            <input type="time" wire:model="dueTime" class="mt-1 w-full rounded border-gray-300" />
        </label>
    </div>
    <div class="mt-3">
        <button wire:click="save" class="rounded bg-blue-600 px-3 py-1 text-white hover:bg-blue-700">Add chore</button>
    </div>
</div>
