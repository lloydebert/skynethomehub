<div class="max-w-xs mx-auto p-6 bg-gray-100 rounded">
    <h3 class="text-lg font-semibold mb-3">Enter PIN</h3>
    <input
        type="text"
        inputmode="numeric"
        maxlength="4"
        wire:model="pin"
        wire:keydown.enter="verify"
        dusk="pin-input"
        class="block w-full text-2xl tracking-widest text-center rounded border-gray-300"
        autofocus
    >
    @error('pin') <p class="mt-2 text-sm text-red-600" dusk="pin-error">{{ $message }}</p> @enderror
    <button
        type="button"
        wire:click="verify"
        dusk="pin-submit"
        class="mt-3 w-full px-4 py-2 rounded bg-blue-600 text-white"
    >Confirm</button>
</div>
