<div class="relative">
    <livewire:calendar.month-strip />
    <livewire:calendar.agenda />

    <button
        wire:click="openNew"
        class="fixed bottom-6 right-6 h-12 w-12 rounded-full bg-blue-600 text-2xl text-white shadow-lg hover:bg-blue-700"
        aria-label="New event"
    >+</button>

    @if($formOpen)
        <div class="fixed inset-0 z-20 flex items-center justify-center bg-black/40" wire:click.self="closeForm">
            <livewire:calendar.event-form :event-id="$editingEventId" :key="'form-' . ($editingEventId ?? 'new')" />
        </div>
    @endif
</div>
