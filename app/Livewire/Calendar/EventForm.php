<?php

namespace App\Livewire\Calendar;

use App\Enums\UserRole;
use App\Events\EventCreated;
use App\Events\EventDeleted;
use App\Events\EventUpdated;
use App\Exceptions\PinRequiredException;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use App\Services\KioskPinGate;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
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

        $action = $this->eventId ? 'event.update' : 'event.create';
        try {
            app(KioskPinGate::class)->ensure($action);
        } catch (PinRequiredException) {
            $payload = [
                'formData' => $this->snapshotFormData(),
            ];
            if ($this->eventId) {
                $payload['eventId'] = $this->eventId;
            }
            $this->dispatch('kiosk:pin-required', action: $action, payload: $payload);
            return;
        }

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

        try {
            app(KioskPinGate::class)->ensure('event.delete');
        } catch (PinRequiredException) {
            $this->dispatch('kiosk:pin-required',
                action: 'event.delete',
                payload: ['eventId' => $event->id]);
            return;
        }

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

    private function snapshotFormData(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'startDate' => $this->startDate,
            'startTime' => $this->startTime,
            'endDate' => $this->endDate,
            'endTime' => $this->endTime,
            'allDay' => $this->allDay,
            'location' => $this->location,
            'categoryId' => $this->categoryId,
            'attendees' => $this->attendees,
        ];
    }

    private function hydrateFromPayload(array $formData): void
    {
        $this->title = $formData['title'] ?? $this->title;
        $this->description = $formData['description'] ?? $this->description;
        $this->startDate = $formData['startDate'] ?? $this->startDate;
        $this->startTime = $formData['startTime'] ?? $this->startTime;
        $this->endDate = $formData['endDate'] ?? $this->endDate;
        $this->endTime = $formData['endTime'] ?? $this->endTime;
        $this->allDay = (bool) ($formData['allDay'] ?? $this->allDay);
        $this->location = $formData['location'] ?? $this->location;
        $this->categoryId = $formData['categoryId'] ?? $this->categoryId;
        $this->attendees = $formData['attendees'] ?? $this->attendees;
    }

    #[On('kiosk:pin-cleared')]
    public function onPinCleared(string $action, array $payload = [], ?int $userId = null): void
    {
        if (! in_array($action, ['event.create', 'event.update', 'event.delete'], true)) {
            return;
        }

        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        if ($userId === null || $actor === null || $actor->id !== $userId) {
            return;
        }

        if ($action === 'event.delete') {
            $eventId = $payload['eventId'] ?? null;
            if (! is_int($eventId)) {
                return;
            }
            $this->eventId = $eventId;
            $this->delete();
            return;
        }

        if ($action === 'event.update') {
            $eventId = $payload['eventId'] ?? null;
            if (is_int($eventId)) {
                $this->eventId = $eventId;
            }
        }

        if (isset($payload['formData']) && is_array($payload['formData'])) {
            $this->hydrateFromPayload($payload['formData']);
        }

        $this->save();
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
