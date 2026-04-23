<div class="mx-auto max-w-2xl px-4 pt-4">
    <div class="mb-2 flex items-center justify-between">
        <button wire:click="step(-1)" class="rounded border border-gray-300 px-2 py-1 text-sm">‹</button>
        <span class="text-sm font-semibold">{{ $monthCursor->format('F Y') }}</span>
        <button wire:click="step(1)" class="rounded border border-gray-300 px-2 py-1 text-sm">›</button>
    </div>
    <div class="grid grid-cols-7 gap-1 text-center text-xs">
        @foreach(['S','M','T','W','T','F','S'] as $d)
            <div class="font-medium text-gray-500">{{ $d }}</div>
        @endforeach

        {{-- Blank cells for the day-of-week alignment of the 1st --}}
        @for($i = 0; $i < $monthCursor->dayOfWeek; $i++)
            <div></div>
        @endfor

        @foreach($grid as $day)
            @php
                $iso = $day->toDateString();
                $hasEvent = in_array($iso, $daysWithEvents, true);
                $isToday = $day->isToday();
            @endphp
            <button
                wire:click="pickDay('{{ $iso }}')"
                class="flex aspect-square flex-col items-center justify-center rounded {{ $isToday ? 'ring-2 ring-blue-500' : '' }} hover:bg-gray-100"
            >
                <span class="text-sm">{{ $day->day }}</span>
                @if($hasEvent)
                    <span class="mt-0.5 block h-1 w-1 rounded-full bg-blue-500"></span>
                @endif
            </button>
        @endforeach
    </div>
</div>
