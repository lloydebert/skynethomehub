<?php

use App\Enums\LedgerReason;
use App\Enums\RedemptionStatus;
use App\Events\RewardDecided;
use App\Events\RewardFulfilled;
use App\Livewire\Rewards\Approvals;
use App\Models\PointsLedgerEntry;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
    Auth::login($this->adult);
});

it('approve writes a ledger debit and dispatches RewardDecided', function () {
    PointsLedgerEntry::factory()->credit(20)->create(['user_id' => $this->kid->id]);
    $reward = Reward::factory()->create(['cost_points' => 10]);
    $r = RewardRedemption::factory()->for($this->kid)->for($reward)->create();

    Event::fake([RewardDecided::class]);

    Livewire::test(Approvals::class)
        ->call('approve', $r->id)
        ->assertHasNoErrors();

    expect($r->fresh()->status)->toBe(RedemptionStatus::Approved);

    $debit = PointsLedgerEntry::where('user_id', $this->kid->id)->where('reason', LedgerReason::RewardRedeemed->value)->first();
    expect($debit->delta)->toBe(-10)
        ->and($debit->reference_id)->toBe($r->id);

    Event::assertDispatched(RewardDecided::class, fn ($e) =>
        $e->redemptionId === $r->id && $e->decision === 'approved'
    );
});

it('deny does NOT write a ledger row and flips status only', function () {
    $reward = Reward::factory()->create(['cost_points' => 10]);
    $r = RewardRedemption::factory()->for($this->kid)->for($reward)->create();

    Event::fake([RewardDecided::class]);

    Livewire::test(Approvals::class)->call('deny', $r->id)->assertHasNoErrors();

    expect($r->fresh()->status)->toBe(RedemptionStatus::Denied);
    expect(PointsLedgerEntry::count())->toBe(0);
    Event::assertDispatched(RewardDecided::class, fn ($e) => $e->decision === 'denied');
});

it('approve & fulfill flips to fulfilled and dispatches both RewardDecided and RewardFulfilled', function () {
    PointsLedgerEntry::factory()->credit(20)->create(['user_id' => $this->kid->id]);
    $reward = Reward::factory()->create(['cost_points' => 10]);
    $r = RewardRedemption::factory()->for($this->kid)->for($reward)->create();

    Event::fake([RewardDecided::class, RewardFulfilled::class]);

    Livewire::test(Approvals::class)->call('approveAndFulfill', $r->id)->assertHasNoErrors();

    expect($r->fresh()->status)->toBe(RedemptionStatus::Fulfilled);
    Event::assertDispatched(RewardDecided::class);
    Event::assertDispatched(RewardFulfilled::class);
});

it('race: second approve fails cleanly when balance dropped', function () {
    PointsLedgerEntry::factory()->credit(10)->create(['user_id' => $this->kid->id]);
    $reward = Reward::factory()->create(['cost_points' => 10]);
    $r1 = RewardRedemption::factory()->for($this->kid)->for($reward)->create();
    $r2 = RewardRedemption::factory()->for($this->kid)->for($reward)->create();

    Livewire::test(Approvals::class)->call('approve', $r1->id)->assertHasNoErrors();
    // Balance is now 0; second approve must fail with a validation error.
    Livewire::test(Approvals::class)
        ->call('approve', $r2->id)
        ->assertHasErrors('approve');

    expect($r2->fresh()->status)->toBe(RedemptionStatus::Requested);
});
