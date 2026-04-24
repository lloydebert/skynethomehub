<?php

use App\Enums\DeviceKind;
use App\Enums\RedemptionStatus;
use App\Enums\UserRole;
use App\Events\ChoreUncompleted;
use App\Events\EventCreated;
use App\Events\EventDeleted;
use App\Events\EventUpdated;
use App\Events\RewardRequested;
use App\Livewire\Calendar\EventForm;
use App\Livewire\Chores\Index as ChoresIndex;
use App\Livewire\Rewards\Catalog;
use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\Device;
use App\Models\Event as CalendarEvent;
use App\Models\Reward;
use App\Models\User;
use App\Services\PointsLedger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid(pin: '1234')->create();

    $this->kiosk = Device::factory()->kiosk($this->adult)->create();

    app(\App\Services\SettingsService::class)->set('kiosk.require_pin_for_sensitive_actions', true);

    Cache::forget('pin_failures_user:' . $this->kid->id);

    // Livewire tests rebind 'request' for each HTTP call (kernel.handle rebinds it).
    // Use rebinding to set kiosk attributes on every fresh request so KioskPinGate fires.
    $kiosk = $this->kiosk;
    $kid = $this->kid;
    app()->rebinding('request', function ($app, $request) use ($kiosk, $kid) {
        $request->attributes->set('skynet_device', $kiosk);
        $request->attributes->set('acting_user', $kid);
    });
});

it('Catalog::request dispatches kiosk:pin-required and replays on kiosk:pin-cleared', function () {
    $reward = Reward::factory()->create(['cost_points' => 1, 'active' => true]);
    app(PointsLedger::class)
        ->credit($this->kid, 5, \App\Enums\LedgerReason::Adjustment, null, 'seed');

    Event::fake([RewardRequested::class]);

    $c = Livewire::test(Catalog::class)
        ->call('request', $reward->id)
        ->assertDispatched('kiosk:pin-required',
            action: 'reward.request',
            payload: ['rewardId' => $reward->id]);

    Event::assertNotDispatched(RewardRequested::class);

    // Simulate successful PIN verification so the replay proceeds past the gate
    app(\App\Services\KioskSession::class)->markPinVerified($this->kid->id);

    $c->dispatch('kiosk:pin-cleared',
        action: 'reward.request',
        payload: ['rewardId' => $reward->id],
        userId: $this->kid->id);

    Event::assertDispatched(RewardRequested::class);
});

it('Chores\\Index::uncomplete dispatches pin-required and replays', function () {
    $template = ChoreTemplate::factory()->create();
    $chore = Chore::factory()->create([
        'chore_template_id' => $template->id,
        'assigned_user_id' => $this->kid->id,
        'title' => 'Dishes',
        'points' => 3,
        'due_at' => now()->addDay(),
        'completed_at' => now()->subMinutes(2),
        'completed_by_user_id' => $this->kid->id,
    ]);

    Event::fake([ChoreUncompleted::class]);

    $c = Livewire::test(ChoresIndex::class)
        ->call('uncomplete', $chore->id)
        ->assertDispatched('kiosk:pin-required',
            action: 'chore.uncomplete',
            payload: ['choreId' => $chore->id]);

    Event::assertNotDispatched(ChoreUncompleted::class);

    app(\App\Services\KioskSession::class)->markPinVerified($this->kid->id);

    $c->dispatch('kiosk:pin-cleared',
        action: 'chore.uncomplete',
        payload: ['choreId' => $chore->id],
        userId: $this->kid->id);

    Event::assertDispatched(ChoreUncompleted::class);
});

it('EventForm::save (create branch) dispatches pin-required and replays', function () {
    app(\App\Services\SettingsService::class)->set('calendar.kids_can_create_events', true);

    Event::fake([EventCreated::class]);

    $c = Livewire::test(EventForm::class)
        ->set('title', 'Soccer practice')
        ->set('startDate', now()->addDays(3)->toDateString())
        ->set('startTime', '16:00')
        ->call('save');

    $c->assertDispatched('kiosk:pin-required',
        action: 'event.create');

    Event::assertNotDispatched(EventCreated::class);

    // Extract the payload snapshot captured in the pin-required dispatch
    $pinRequired = collect($c->effects['dispatches'] ?? [])->first(
        fn ($e) => ($e['name'] ?? '') === 'kiosk:pin-required'
    );
    expect($pinRequired)->not->toBeNull();

    app(\App\Services\KioskSession::class)->markPinVerified($this->kid->id);

    $c->dispatch('kiosk:pin-cleared',
        action: 'event.create',
        payload: $pinRequired['params']['payload'],
        userId: $this->kid->id);

    Event::assertDispatched(EventCreated::class);
});

it('EventForm::save (update branch) dispatches pin-required and replays', function () {
    $existing = CalendarEvent::factory()->create([
        'created_by_user_id' => $this->kid->id,
        'title' => 'Old title',
    ]);

    Event::fake([EventUpdated::class]);

    $c = Livewire::test(EventForm::class, ['eventId' => $existing->id])
        ->set('title', 'New title')
        ->call('save')
        ->assertDispatched('kiosk:pin-required',
            action: 'event.update');

    Event::assertNotDispatched(EventUpdated::class);

    app(\App\Services\KioskSession::class)->markPinVerified($this->kid->id);

    $c->dispatch('kiosk:pin-cleared',
        action: 'event.update',
        payload: ['eventId' => $existing->id, 'formData' => ['title' => 'New title']],
        userId: $this->kid->id);

    Event::assertDispatched(EventUpdated::class);
});

it('EventForm::delete dispatches pin-required and replays', function () {
    $existing = CalendarEvent::factory()->create([
        'created_by_user_id' => $this->kid->id,
    ]);

    Event::fake([EventDeleted::class]);

    $c = Livewire::test(EventForm::class, ['eventId' => $existing->id])
        ->call('delete')
        ->assertDispatched('kiosk:pin-required',
            action: 'event.delete',
            payload: ['eventId' => $existing->id]);

    Event::assertNotDispatched(EventDeleted::class);

    app(\App\Services\KioskSession::class)->markPinVerified($this->kid->id);

    $c->dispatch('kiosk:pin-cleared',
        action: 'event.delete',
        payload: ['eventId' => $existing->id],
        userId: $this->kid->id);

    Event::assertDispatched(EventDeleted::class);
});

it('drops kiosk:pin-cleared silently when userId does not match the current acting user', function () {
    $reward = Reward::factory()->create(['cost_points' => 1, 'active' => true]);
    app(PointsLedger::class)
        ->credit($this->kid, 5, \App\Enums\LedgerReason::Adjustment, null, 'seed');

    Event::fake([RewardRequested::class]);

    $c = Livewire::test(Catalog::class)
        ->call('request', $reward->id);

    Event::assertNotDispatched(RewardRequested::class);

    // Simulate that the original kid's PIN cleared in the modal,
    // but by the time the replay fires a different kid (id + 999) is acting.
    // The current acting_user is still $this->kid via the rebinding,
    // so sending a non-matching userId must be dropped.
    app(\App\Services\KioskSession::class)->markPinVerified($this->kid->id);

    $c->dispatch('kiosk:pin-cleared',
        action: 'reward.request',
        payload: ['rewardId' => $reward->id],
        userId: $this->kid->id + 999);

    Event::assertNotDispatched(RewardRequested::class);
});

it('PinPrompt::verify stamps the KioskSession reverify window before dispatching pin.verified', function () {
    $kiosk = $this->kiosk;
    $kid = $this->kid;
    // Populate the request attributes and session acting-user the way a
    // real kiosk request would, so KioskPinGate sees the kid acting on a kiosk.
    app()->rebinding('request', function ($app, $request) use ($kiosk, $kid) {
        $request->attributes->set('skynet_device', $kiosk);
        $request->attributes->set('acting_user', $kid);
    });

    Livewire::test(\App\Livewire\Kiosk\PinPrompt::class, ['userId' => $this->kid->id])
        ->set('pin', '1234')
        ->call('verify')
        ->assertDispatched('pin.verified', userId: $this->kid->id);

    // The stamp must exist so the subsequent replay's KioskPinGate::ensure() no-ops.
    expect(app(\App\Services\KioskSession::class)->hasRecentPinVerification($this->kid->id))
        ->toBeTrue();
});

it('skips the PIN gate entirely when acting-user is an adult', function () {
    $reward = Reward::factory()->create(['cost_points' => 1, 'active' => true]);
    app(PointsLedger::class)
        ->credit($this->adult, 5, \App\Enums\LedgerReason::Adjustment, null, 'seed');

    // Re-register rebinding to use adult instead of kid
    $kiosk = $this->kiosk;
    $adult = $this->adult;
    app()->rebinding('request', function ($app, $request) use ($kiosk, $adult) {
        $request->attributes->set('skynet_device', $kiosk);
        $request->attributes->set('acting_user', $adult);
    });

    Event::fake([RewardRequested::class]);

    Livewire::test(Catalog::class)
        ->call('request', $reward->id)
        ->assertNotDispatched('kiosk:pin-required');

    Event::assertDispatched(RewardRequested::class);
});
