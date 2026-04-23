<?php

namespace App\Livewire\Calendar;

use App\Enums\UserRole;
use App\Events\EventCreated;
use App\Events\EventDeleted;
use App\Events\EventUpdated;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class EventForm extends Component
{
    public ?int $eventId = null;

    public string $title = '';
    public string $description = '';
    public string $startDate = '';
    public string $startTime = '';
    public string $endDate = '';
    public string $endTime = '';
    public bool $allDay = false;
    public string $location = '';
    public ?int $categoryId = null;
    public array $attendees = [];

    public bool $showDeleteConfirm = false;

    public function mount(?int $eventId = null): void
    {
        $this->eventId = $eventId;

        if ($eventId) {
            $event = Event::with('attendees')->findOrFail($eventId);
            $this->title = $event->title;
            $this->description = $event->description ?? '';
            $this->startDate = $event->start_at->toDateString();
            $this->startTime = $event->start_at->format('H:i');
            $this->endDate = $event->end_at?->toDateString() ?? '';
            $this->endTime = $event->end_at?->format('H:i') ?? '';
            $this->allDay = $event->all_day;
            $this->location = $event->location ?? '';
            $this->categoryId = $event->category_id;
            $this->attendees = $event->attendees->pluck('id')->all();
        } else {
            // Only seed startDate; leave end* and startTime empty so computeStartEnd() can apply sensible defaults.
            $this->startDate = now()->toDateString();
        }
    }

    public function save(): void
    {
        $actor = $this->actor();
        abort_unless($actor !== null, 403);

        $ability = $this->eventId ? 'update' : 'create';
        $target = $this->eventId ? Event::findOrFail($this->eventId) : Event::class;
        abort_unless(Gate::forUser($actor)->allows($ability, $target), 403);

        $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'startDate' => ['required', 'date'],
            'startTime' => ['nullable', 'date_format:H:i'],
            'endDate' => ['nullable', 'date'],
            'endTime' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:200'],
            'categoryId' => ['nullable', 'exists:event_categories,id'],
            'attendees' => ['array'],
            'attendees.*' => ['integer', 'exists:users,id'],
        ]);

        [$start, $end] = $this->computeStartEnd();

        if ($end->lt($start)) {
            $this->addError('endTime', 'End must be at or after start.');
            return;
        }

        DB::transaction(function () use ($start, $end, $actor) {
            $data = [
                'title' => $this->title,
                'description' => $this->description !== '' ? $this->description : null,
                'start_at' => $start,
                'end_at' => $end,
                'all_day' => $this->allDay,
                'location' => $this->location !== '' ? $this->location : null,
                'category_id' => $this->categoryId,
                'created_by_user_id' => $actor->id,
            ];

            if ($this->eventId) {
                $event = Event::findOrFail($this->eventId);
                unset($data['created_by_user_id']); // preserve original creator
                $event->update($data);
                $event->attendees()->sync($this->attendees);
                EventUpdated::dispatch($event->id);
            } else {
                $event = Event::create($data);
                $event->attendees()->sync($this->attendees);
                $this->eventId = $event->id;
                EventCreated::dispatch($event->id, $actor->id);
            }
        });

        $this->dispatch('calendar:changed');
    }

    public function delete(): void
    {
        abort_unless($this->eventId !== null, 404);

        $actor = $this->actor();
        abort_unless($actor !== null, 403);

        $event = Event::findOrFail($this->eventId);
        abort_unless(Gate::forUser($actor)->allows('delete', $event), 403);

        $eventId = $event->id;
        $event->delete(); // cascades event_attendees
        EventDeleted::dispatch($eventId);

        $this->dispatch('calendar:changed');
    }

    private function computeStartEnd(): array
    {
        if ($this->allDay) {
            $start = Carbon::parse($this->startDate)->startOfDay();
            $end = Carbon::parse($this->endDate !== '' ? $this->endDate : $this->startDate)->endOfDay();
            return [$start, $end];
        }

        $start = Carbon::parse($this->startDate . ' ' . ($this->startTime ?: '09:00'));
        if ($this->endDate === '' && $this->endTime === '') {
            $end = $start->copy()->addHour();
        } else {
            $end = Carbon::parse(
                ($this->endDate ?: $this->startDate) . ' ' . ($this->endTime ?: $start->copy()->addHour()->format('H:i'))
            );
        }
        return [$start, $end];
    }

    private function actor(): ?User
    {
        return request()->attributes->get('acting_user') ?? auth()->user();
    }

    public function render()
    {
        return view('livewire.calendar.event-form', [
            'categories' => EventCategory::orderBy('name')->get(),
            'family' => User::query()
                ->whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])
                ->orderBy('name')
                ->get(),
        ]);
    }
}
