<div class="max-w-md mx-auto py-10 px-6">
    <h1 class="text-2xl font-bold mb-4">Register this device</h1>
    <p class="text-gray-600 mb-6">An adult must authenticate to add a device.</p>

    <div class="space-y-4">
        <label class="block">
            <span class="text-sm">Adult email</span>
            <input type="email" wire:model="email" class="mt-1 block w-full rounded border-gray-300">
            @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </label>

        <label class="block">
            <span class="text-sm">Password</span>
            <input type="password" wire:model="password" class="mt-1 block w-full rounded border-gray-300">
            @error('password') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </label>

        <label class="block">
            <span class="text-sm">Device name (e.g. "Kitchen Wall")</span>
            <input type="text" wire:model="name" class="mt-1 block w-full rounded border-gray-300">
            @error('name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </label>

        <label class="block">
            <span class="text-sm">Device kind</span>
            <select wire:model="kind" class="mt-1 block w-full rounded border-gray-300">
                <option value="personal">Personal (phone)</option>
                <option value="tablet_personal">Personal tablet (iPad)</option>
                <option value="kiosk">Kiosk (shared wall tablet)</option>
            </select>
        </label>

        <button type="button" wire:click="register" class="w-full px-4 py-2 rounded bg-blue-600 text-white">Register</button>
    </div>
</div>
