<div class="max-w-4xl mx-auto py-10 px-6 space-y-6">
    <header class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold">{{ $device->name }}</h1>
            <p class="text-sm text-gray-600">Kind: {{ $device->kind->value }} · Preset: {{ $device->layout?->preset?->value ?? 'none' }}</p>
        </div>
        <div class="text-right text-sm">
            @if ($actingUser)
                <p>Acting as: <strong>{{ $actingUser->name }}</strong></p>
            @else
                <p class="text-gray-500">No acting user</p>
            @endif
        </div>
    </header>

    @if ($device->kind === \App\Enums\DeviceKind::Kiosk)
        <livewire:kiosk.avatar-strip />
    @endif

    <section class="p-8 bg-white rounded shadow">
        <p class="text-gray-700">SkyNet foundation is up.</p>
        <p class="text-sm text-gray-500 mt-2">Widgets land in Plan 1B and 1C.</p>
    </section>
</div>
