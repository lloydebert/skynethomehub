<div>
    @if ($preset === 'kiosk')
        <div class="p-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($widgetSlots as $slot)
                @switch($slot['widget'] ?? null)
                    @case('grocery_peek')
                        <livewire:widgets.grocery-peek
                            :size="$slot['size'] ?? 'small'"
                            :limit="$slot['limit'] ?? 8"
                            wire:key="grocery-peek"
                        />
                        @break
                    @case('avatar_strip')
                        <livewire:kiosk.avatar-strip wire:key="avatar-strip" />
                        @break
                    @default
                        <x-widget-placeholder :name="$slot['widget'] ?? 'unknown'" :size="$slot['size'] ?? 'medium'" />
                @endswitch
            @endforeach
        </div>
    @else
        <x-dashboard-coming-soon :preset="$preset" />
    @endif
</div>
