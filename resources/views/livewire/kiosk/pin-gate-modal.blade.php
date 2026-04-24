<div>
    @if ($visible && $userId !== null)
        <div
            class="fixed inset-0 z-[90] bg-black/50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Enter PIN"
            x-data
            x-on:keydown.escape.window="$wire.cancel()"
        >
            <div class="bg-white rounded-2xl shadow-xl p-6 w-full max-w-sm">
                <livewire:kiosk.pin-prompt
                    :user-id="$userId"
                    wire:key="{{ 'pin-prompt-' . $userId }}"
                />
                <button
                    type="button"
                    wire:click="cancel"
                    class="mt-4 w-full text-sm text-gray-500 hover:text-gray-700"
                    dusk="pin-modal-cancel"
                >
                    Cancel
                </button>
            </div>
        </div>
    @endif
</div>
