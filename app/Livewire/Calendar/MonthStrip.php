<?php

namespace App\Livewire\Calendar;

use App\Models\Event;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Livewire\Attributes\On;
use Livewire\Component;

class MonthStrip extends Component
{
    public string $monthCursorIso; // YYYY-MM-01

    public function mount(): void
    {
        $this->monthCursorIso = now()->startOfMonth()->toDateString();
    }

    #[On('calendar:changed')]
    public function refresh(): void {}

    public function step(int $delta): void
    {
        $this->monthCursorIso = CarbonImmutable::parse($this->monthCursorIso)
            ->addMonths($delta)
            ->startOfMonth()
            ->toDateString();
    }

    public function pickDay(string $date): void
    {
        $this->dispatch('calendar:focus-date', date: $date);
    }

    public function render()
    {
        $monthCursor = CarbonImmutable::parse($this->monthCursorIso);
        $monthStart = $monthCursor->startOfMonth();
        $monthEnd = $monthCursor->endOfMonth();

        $events = Event::query()
            ->where('start_at', '<=', $monthEnd)
            ->where(function ($q) use ($monthStart) {
                $q->whereNull('end_at')->orWhere('end_at', '>=', $monthStart);
            })
            ->get(['id', 'start_at', 'end_at', 'all_day']);

        $daysWithEvents = [];
        foreach ($events as $event) {
            $from = Carbon::parse($event->start_at)->max($monthStart)->startOfDay();
            $to = ($event->end_at ? Carbon::parse($event->end_at) : Carbon::parse($event->start_at))->min($monthEnd)->startOfDay();
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $daysWithEvents[$d->toDateString()] = true;
            }
        }

        $daysWithEvents = array_keys($daysWithEvents);

        $grid = [];
        for ($d = $monthStart->copy(); $d->lte($monthEnd); $d = $d->addDay()) {
            $grid[] = $d;
        }

        return view('livewire.calendar.month-strip', [
            'monthCursor' => $monthCursor,
            'daysWithEvents' => $daysWithEvents,
            'grid' => $grid,
        ]);
    }
}
