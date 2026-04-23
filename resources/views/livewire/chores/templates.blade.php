<div class="mx-auto max-w-3xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">Chore templates</h1>

    <div class="mb-6 rounded border border-gray-200 bg-white p-4">
        <h2 class="mb-2 text-lg font-semibold">{{ $form['id'] ? 'Edit template' : 'New template' }}</h2>

        <div class="grid grid-cols-2 gap-3">
            <label class="block col-span-2">
                <span class="text-sm font-medium">Title</span>
                <input wire:model="form.title" class="mt-1 w-full rounded border-gray-300" />
                @error('form.title') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium">Points</span>
                <input type="number" wire:model="form.points" class="mt-1 w-full rounded border-gray-300" />
                @error('form.points') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium">Category (optional)</span>
                <input wire:model="form.category" class="mt-1 w-full rounded border-gray-300" />
            </label>

            <label class="block">
                <span class="text-sm font-medium">Cadence</span>
                <select wire:model.live="form.cadence_type" class="mt-1 w-full rounded border-gray-300">
                    <option value="daily">Daily</option>
                    <option value="weekdays">Weekdays</option>
                    <option value="weekly">Weekly</option>
                    <option value="every_n_days">Every N days</option>
                </select>
            </label>

            @if($form['cadence_type'] === 'weekly')
                <label class="block">
                    <span class="text-sm font-medium">Day of week</span>
                    <select wire:model="form.weekly_day" class="mt-1 w-full rounded border-gray-300">
                        @foreach(['monday','tuesday','wednesday','thursday','friday','saturday','sunday'] as $d)
                            <option value="{{ $d }}">{{ ucfirst($d) }}</option>
                        @endforeach
                    </select>
                </label>
            @elseif($form['cadence_type'] === 'every_n_days')
                <label class="block">
                    <span class="text-sm font-medium">Every N days</span>
                    <input type="number" min="1" wire:model="form.every_n" class="mt-1 w-full rounded border-gray-300" />
                </label>
            @else
                <div></div>
            @endif

            <label class="block">
                <span class="text-sm font-medium">Assignment</span>
                <select wire:model.live="form.assignment_type" class="mt-1 w-full rounded border-gray-300">
                    <option value="fixed">Fixed</option>
                    <option value="rotation">Rotation</option>
                </select>
            </label>

            @if($form['assignment_type'] === 'fixed')
                <label class="block">
                    <span class="text-sm font-medium">Assigned to</span>
                    <select wire:model="form.assignment_user_id" class="mt-1 w-full rounded border-gray-300">
                        <option value="">—</option>
                        @foreach($family as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </label>
            @else
                <fieldset class="col-span-2">
                    <legend class="text-sm font-medium">Rotation order</legend>
                    <div class="mt-1 grid grid-cols-3 gap-1">
                        @foreach($family as $u)
                            <label class="flex items-center gap-2">
                                <input type="checkbox" wire:model="form.rotation" value="{{ $u->id }}" class="h-4 w-4" />
                                <span class="text-sm">{{ $u->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
        </div>

        <div class="mt-4 flex gap-2">
            <button wire:click="save" class="rounded bg-blue-600 px-3 py-1 text-white hover:bg-blue-700">
                {{ $form['id'] ? 'Update' : 'Create' }}
            </button>
            @if($form['id'])
                <button wire:click="resetForm" class="rounded border border-gray-300 px-3 py-1">Cancel</button>
            @endif
        </div>
    </div>

    <section>
        <h2 class="mb-2 text-lg font-semibold">All templates</h2>
        @forelse($templates as $t)
            <div class="flex items-center justify-between border-b border-gray-100 py-2 {{ $t->active ? '' : 'opacity-50' }}">
                <div>
                    <div class="font-medium">{{ $t->title }} <span class="text-sm text-gray-500">({{ $t->points }}pt)</span></div>
                    <div class="text-xs text-gray-500">{{ $t->cadence_type->value }} · {{ $t->assignment_type->value }}</div>
                </div>
                <div class="flex gap-2">
                    <button wire:click="edit({{ $t->id }})" class="text-sm text-blue-600 hover:underline">Edit</button>
                    @if($t->active)
                        <button wire:click="deactivate({{ $t->id }})" class="text-sm text-red-600 hover:underline">Deactivate</button>
                    @endif
                </div>
            </div>
        @empty
            <p class="py-4 text-sm text-gray-500">No templates yet.</p>
        @endforelse
    </section>
</div>
