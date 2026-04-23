<?php

use App\Enums\LedgerReason;
use App\Events\PointsAdjusted;
use App\Livewire\Rewards\Adjustment;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
    Auth::login($this->adult);
});

it('writes a positive adjustment row with a note and dispatches PointsAdjusted', function () {
    Event::fake([PointsAdjusted::class]);

    Livewire::test(Adjustment::class)
        ->set('targetUserId', $this->kid->id)
        ->set('delta', 5)
        ->set('note', 'Helped without being asked')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('adjustment:saved');

    $entry = PointsLedgerEntry::latest('id')->first();
    expect($entry->user_id)->toBe($this->kid->id)
        ->and($entry->delta)->toBe(5)
        ->and($entry->reason)->toBe(LedgerReason::Adjustment)
        ->and($entry->note)->toBe('Helped without being asked');

    Event::assertDispatched(PointsAdjusted::class, fn ($e) => $e->userId === $this->kid->id && $e->delta === 5);
});

it('supports negative delta as a penalty', function () {
    PointsLedgerEntry::factory()->credit(10)->create(['user_id' => $this->kid->id]);

    Livewire::test(Adjustment::class)
        ->set('targetUserId', $this->kid->id)
        ->set('delta', -3)
        ->set('note', 'Lost remote')
        ->call('save')
        ->assertHasNoErrors();

    expect(app(\App\Services\PointsLedger::class)->balance($this->kid))->toBe(7);
});

it('requires a note', function () {
    Livewire::test(Adjustment::class)
        ->set('targetUserId', $this->kid->id)
        ->set('delta', 5)
        ->set('note', '')
        ->call('save')
        ->assertHasErrors('note');
});

it('refuses non-adult actors', function () {
    Auth::logout();
    app('request')->attributes->set('acting_user', $this->kid);

    Livewire::test(Adjustment::class)
        ->set('targetUserId', $this->kid->id)
        ->set('delta', 99)
        ->set('note', 'Self-reward')
        ->call('save')
        ->assertForbidden();
});
