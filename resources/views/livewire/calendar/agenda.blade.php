<div class="mx-auto max-w-2xl p-4">
    <div class="mb-4 flex items-center gap-2">
        <label class="text-sm font-medium">Range:</label>
        <button wire:click="setRange(7)" class="rounded px-2 py-1 text-sm {{ $rangeDays === 7 ? 'bg-blue-600 text-white' : 'border border-gray-300' }}">7 days</button>
        <button wire:click="setRange(30)" class="rounded px-2 py-1 text-sm {{ $rangeDays === 30 ? 'bg-blue-600 text-white' : 'border border-gray-300' }}">30 days</button>
        <button wire:click="setRange(90)" class="rounded px-2 py-1 text-sm {{ $rangeDays === 90 ? 'bg-blue-600 text-white' : 'border border-gray-300' }}">90 days</button>
        @if($focusDate)
            <button wire:click="clearFocus" class="ml-auto text-sm text-blue-600">Clear focus ({{ $focusDate }})</button>
        @endif
    </div>

    @forelse($grouped as $day => $events)
        <div class="mb-5">
            <h3 class="mb-1 text-sm font-semibold text-gray-600">
                {{ \Carbon\Carbon::parse($day)->isToday() ? 'Today' : (\Carbon\Carbon::parse($day)->isTomorrow() ? 'Tomorrow' : \Carbon\Carbon::parse($day)->format('D M j')) }}
            </h3>
            @foreach($events as $event)
                <button
                    wire:click="$dispatch('calendar:edit-event', { eventId: {{ $event->id }} })"
                    class="mb-1 flex w-full items-start gap-3 rounded border-l-4 bg-white p-3 text-left shadow-sm hover:bg-gray-50"
                    style="border-left-color: {{ $event->category?->color ?? '#888' }}"
                >
                    <div class="flex-1">
                        <div class="font-medium">{{ $event->title }}</div>
                        <div class="text-sm text-gray-500">
                            @if($event->all_day)
                                All day
                            @elseif($event->spansMultipleDays())
                                {{ $event->start_at->format('D g A') }} → {{ $event->end_at->format('D g A') }}
                            @else
                                {{ $event->start_at->format('g:i A') }}@if($event->end_at) – {{ $event->end_at->format('g:i A') }}@endif
                            @endif
                            @if($event->location) · {{ $event->location }} @endif
                        </div>
                    </div>
                    <div class="flex -space-x-1">
                        @foreach($event->attendees->take(4) as $a)
                            <span class="inline-block h-6 w-6 rounded-full text-center text-xs leading-6" style="background: {{ $a->avatar_color }}">{{ $a->avatar_emoji }}</span>
                        @endforeach
                        @if($event->attendees->count() > 4)
                            <span class="text-xs text-gray-500">+{{ $event->attendees->count() - 4 }}</span>
                        @endif
                    </div>
                </button>
            @endforeach
        </div>
    @empty
        <p class="py-8 text-center text-gray-500">No events in this window.</p>
    @endforelse
</div>
