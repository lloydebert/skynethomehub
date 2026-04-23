<?php

namespace App\Livewire\Calendar;

use App\Models\Event;
use Livewire\Attributes\On;
use Livewire\Component;

class Agenda extends Component
{
    public int $rangeDays = 30;
    public ?string $focusDate = null; // ISO date; when set, only this day renders

    #[On('calendar:changed')]
    public function refresh(): void {}

    #[On('calendar:focus-date')]
    public function focus(string $date): void
    {
        $this->focusDate = $date;
    }

    public function setRange(int $days): void
    {
        $this->rangeDays = in_array($days, [7, 30, 90], true) ? $days : 30;
        $this->focusDate = null;
    }

    public function clearFocus(): void
    {
        $this->focusDate = null;
    }

    public function render()
    {
        $start = now()->startOfDay();
        $end = $this->focusDate
            ? \Carbon\Carbon::parse($this->focusDate)->endOfDay()
            : $start->copy()->addDays($this->rangeDays)->endOfDay();
        $windowStart = $this->focusDate
            ? \Carbon\Carbon::parse($this->focusDate)->startOfDay()
            : $start;

        $events = Event::query()
            ->with(['category', 'attendees', 'createdBy'])
            ->where(function ($q) use ($windowStart, $end) {
                // An event intersects [windowStart, end] if start_at <= end AND (end_at IS NULL OR end_at >= windowStart).
                $q->where('start_at', '<=', $end)
                  ->where(function ($q) use ($windowStart) {
                      $q->whereNull('end_at')->orWhere('end_at', '>=', $windowStart);
                  });
            })
            ->get();

        $grouped = [];
        foreach ($events as $event) {
            $dayKey = $event->start_at->toDateString();
            $grouped[$dayKey][] = $event;
        }

        ksort($grouped);
        foreach ($grouped as $day => $list) {
            usort($list, function ($a, $b) {
                if ($a->all_day !== $b->all_day) {
                    return $a->all_day ? -1 : 1;
                }
                return $a->start_at <=> $b->start_at;
            });
            $grouped[$day] = $list;
        }

        return view('livewire.calendar.agenda', [
            'grouped' => $grouped,
        ]);
    }
}
