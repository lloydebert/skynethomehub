<div
    class="pointer-events-none fixed top-4 right-4 z-[100] flex flex-col gap-2 w-[min(22rem,calc(100vw-2rem))]"
    aria-live="polite"
    aria-atomic="true"
>
    @foreach ($toasts as $toast)
        <div
            wire:key="toast-{{ $toast['id'] }}"
            x-data="{
                autoDismissMs: @js($toast['type'] === 'error' ? 8000 : 4000),
                id: @js($toast['id'])
            }"
            x-init="setTimeout(() => $wire.dismiss(id), autoDismissMs)"
            @click="$wire.dismiss(id)"
            class="pointer-events-auto cursor-pointer rounded-lg shadow-lg border px-4 py-3 text-sm
                @class([
                    'bg-emerald-50 border-emerald-200 text-emerald-900' => $toast['type'] === 'success',
                    'bg-sky-50 border-sky-200 text-sky-900'             => $toast['type'] === 'info',
                    'bg-amber-50 border-amber-200 text-amber-900'       => $toast['type'] === 'warn',
                    'bg-rose-50 border-rose-200 text-rose-900'          => $toast['type'] === 'error',
                ])"
            role="status"
        >
            {{ $toast['message'] }}
        </div>
    @endforeach
</div>
