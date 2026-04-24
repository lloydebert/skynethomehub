<div class="flex items-center gap-3 p-3 bg-gray-900 text-white rounded">
    <span class="text-xs opacity-60 mr-2 uppercase tracking-wider">{{ "Who's using this?" }}</span>

    @foreach ($users as $user)
        <button
            type="button"
            wire:click="select({{ $user->id }})"
            class="flex flex-col items-center gap-1"
            title="{{ $user->name }}"
            dusk="avatar-{{ $user->id }}"
        >
            <span
                class="w-12 h-12 rounded-full flex items-center justify-center text-lg border-2 {{ $actingId === $user->id ? 'border-yellow-400 ring-2 ring-yellow-300' : 'border-transparent' }}"
                style="background: {{ $user->avatar_color }}"
            >
                {{ $user->avatar_emoji }}
            </span>
            <span class="text-xs">{{ $user->name }}</span>
        </button>
    @endforeach

    @if ($actingId !== null)
        <button type="button" wire:click="clear" class="ml-auto text-xs opacity-60 hover:opacity-100">Clear</button>
    @endif
</div>
