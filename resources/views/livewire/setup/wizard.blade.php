<div class="max-w-2xl mx-auto py-10 px-6">
    <h1 class="text-3xl font-bold mb-2">Welcome to SkyNet</h1>
    <p class="text-gray-600 mb-8">Let's set up your household. Step {{ $step }} of 5.</p>

    @if ($step === 1)
        <section wire:key="wizard-step-1" class="space-y-4">
            <h2 class="text-xl font-semibold">First adult</h2>

            <label class="block">
                <span class="text-sm">Name</span>
                <input type="text" wire:model="firstAdult.name" class="mt-1 block w-full rounded border-gray-300">
                @error('firstAdult.name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>

            <label class="block">
                <span class="text-sm">Email</span>
                <input type="email" wire:model="firstAdult.email" class="mt-1 block w-full rounded border-gray-300">
                @error('firstAdult.email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>

            <label class="block">
                <span class="text-sm">Password</span>
                <input type="password" wire:model="firstAdult.password" class="mt-1 block w-full rounded border-gray-300">
                @error('firstAdult.password') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>

            <div class="grid grid-cols-2 gap-4">
                <label class="block">
                    <span class="text-sm">Avatar color</span>
                    <input type="color" wire:model="firstAdult.avatar_color" class="mt-1 block w-full h-10 rounded">
                </label>
                <label class="block">
                    <span class="text-sm">Emoji</span>
                    <input type="text" wire:model="firstAdult.avatar_emoji" class="mt-1 block w-full rounded border-gray-300" maxlength="4">
                </label>
            </div>
        </section>
    @elseif ($step === 2)
        <section wire:key="wizard-step-2" class="space-y-4">
            <h2 class="text-xl font-semibold">Other adults (optional)</h2>
            <p class="text-sm text-gray-600">You can invite more adults later from settings.</p>
        </section>
    @elseif ($step === 3)
        <section wire:key="wizard-step-3" class="space-y-4">
            <h2 class="text-xl font-semibold">Kids</h2>
            @foreach ($kids as $i => $kid)
                <div class="border rounded p-3 space-y-2">
                    <label class="block">
                        <span class="text-sm">Name</span>
                        <input type="text" wire:model="kids.{{ $i }}.name" class="mt-1 block w-full rounded border-gray-300">
                        @error("kids.$i.name") <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="block">
                            <span class="text-sm">Color</span>
                            <input type="color" wire:model="kids.{{ $i }}.avatar_color" class="mt-1 block w-full h-10 rounded">
                        </label>
                        <label class="block">
                            <span class="text-sm">Emoji</span>
                            <input type="text" wire:model="kids.{{ $i }}.avatar_emoji" class="mt-1 block w-full rounded border-gray-300" maxlength="4">
                        </label>
                        <label class="block">
                            <span class="text-sm">PIN (4 digits, optional)</span>
                            <input type="text" wire:model="kids.{{ $i }}.pin" class="mt-1 block w-full rounded border-gray-300" maxlength="4" inputmode="numeric">
                        </label>
                    </div>
                    <button type="button" wire:click="removeKid({{ $i }})" class="text-sm text-red-600">Remove kid</button>
                </div>
            @endforeach
            <button type="button" wire:click="addKid" class="text-sm text-blue-600">+ Add another kid</button>
        </section>
    @elseif ($step === 4)
        <section wire:key="wizard-step-4" class="space-y-4">
            <h2 class="text-xl font-semibold">Timezone</h2>
            <label class="block">
                <span class="text-sm">IANA timezone (e.g. America/Chicago)</span>
                <input type="text" wire:model="timezone" wire:key="wizard-input-timezone" class="mt-1 block w-full rounded border-gray-300">
                @error('timezone') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>
        </section>
    @elseif ($step === 5)
        <section wire:key="wizard-step-5" class="space-y-4">
            <h2 class="text-xl font-semibold">Register this device</h2>
            <label class="block">
                <span class="text-sm">Device name (e.g. "Kitchen Wall" or "Alex's phone")</span>
                <input type="text" wire:model="firstDevice.name" wire:key="wizard-input-device-name" class="mt-1 block w-full rounded border-gray-300">
                @error('firstDevice.name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>
            <label class="block">
                <span class="text-sm">Device kind</span>
                <select wire:model="firstDevice.kind" class="mt-1 block w-full rounded border-gray-300">
                    <option value="personal">Personal (phone)</option>
                    <option value="tablet_personal">Personal tablet (iPad)</option>
                    <option value="kiosk">Kiosk (shared wall tablet)</option>
                </select>
                @error('firstDevice.kind') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>
        </section>
    @endif

    <div class="mt-8 flex justify-between">
        <button type="button" wire:click="back" @disabled($step === 1) class="px-4 py-2 rounded bg-gray-200 disabled:opacity-50">Back</button>
        @if ($step < 5)
            <button type="button" wire:click="advance" class="px-4 py-2 rounded bg-blue-600 text-white">Next</button>
        @else
            <button type="button" wire:click="finish" class="px-4 py-2 rounded bg-green-600 text-white">Finish setup</button>
        @endif
    </div>
</div>
