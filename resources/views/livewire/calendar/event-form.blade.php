<div class="w-full max-w-lg rounded-lg border border-gray-200 bg-white p-6">
    <h2 class="mb-4 text-lg font-semibold">
        {{ $eventId ? 'Edit event' : 'New event' }}
    </h2>

    <div class="space-y-3">
        <label class="block">
            <span class="text-sm font-medium">Title</span>
            <input wire:model="title" class="mt-1 w-full rounded border-gray-300" />
            @error('title') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>

        <label class="block">
            <span class="text-sm font-medium">Description</span>
            <textarea wire:model="description" rows="2" class="mt-1 w-full rounded border-gray-300"></textarea>
        </label>

        <div class="flex items-center gap-2">
            <input type="checkbox" wire:model.live="allDay" id="allDay" class="h-4 w-4" />
            <label for="allDay" class="text-sm">All day</label>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <label class="block">
                <span class="text-sm font-medium">Start date</span>
                <input type="date" wire:model="startDate" class="mt-1 w-full rounded border-gray-300" />
                @error('startDate') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="block" @if($allDay) style="display:none" @endif>
                <span class="text-sm font-medium">Start time</span>
                <input type="time" wire:model="startTime" class="mt-1 w-full rounded border-gray-300" />
            </label>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <label class="block">
                <span class="text-sm font-medium">End date</span>
                <input type="date" wire:model="endDate" class="mt-1 w-full rounded border-gray-300" />
            </label>
            <label class="block" @if($allDay) style="display:none" @endif>
                <span class="text-sm font-medium">End time</span>
                <input type="time" wire:model="endTime" class="mt-1 w-full rounded border-gray-300" />
                @error('endTime') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>

        <label class="block">
            <span class="text-sm font-medium">Location</span>
            <input wire:model="location" class="mt-1 w-full rounded border-gray-300" />
        </label>

        <label class="block">
            <span class="text-sm font-medium">Category</span>
            <select wire:model="categoryId" class="mt-1 w-full rounded border-gray-300">
                <option value="">None</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </label>

        <fieldset>
            <legend class="text-sm font-medium">Attendees (leave empty = Everyone)</legend>
            <div class="mt-1 grid grid-cols-2 gap-1">
                @foreach($family as $u)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" wire:model="attendees" value="{{ $u->id }}" class="h-4 w-4" />
                        <span class="text-sm">{{ $u->avatar_emoji }} {{ $u->name }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    </div>

    <div class="mt-5 flex justify-between">
        <div>
            @if($eventId)
                <button wire:click="delete" class="rounded bg-red-600 px-3 py-1 text-white hover:bg-red-700">Delete</button>
            @endif
        </div>
        <div class="flex gap-2">
            <button wire:click="$dispatch('calendar:close-form')" class="rounded border border-gray-300 px-3 py-1">Cancel</button>
            <button wire:click="save" class="rounded bg-blue-600 px-3 py-1 text-white hover:bg-blue-700">Save</button>
        </div>
    </div>
</div>
