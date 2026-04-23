<?php

use App\Enums\RedemptionStatus;
use App\Events\RewardRequested;
use App\Livewire\Rewards\Catalog;
use App\Models\PointsLedgerEntry;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->kid = User::factory()->kid(pin: '1234')->create();
    $this->reward = Reward::factory()->create(['cost_points' => 10, 'active' => true]);
});

it('creates a requested redemption and dispatches RewardRequested', function () {
    // Kid has 15 points.
    PointsLedgerEntry::factory()->credit(15)->create(['user_id' => $this->kid->id]);
    Auth::loginUsingId($this->kid->id); // pretending kid is on personal (no PIN gating in that case)
    Event::fake([RewardRequested::class]);

    Livewire::test(Catalog::class)
        ->call('request', $this->reward->id)
        ->assertHasNoErrors();

    $r = RewardRedemption::latest('id')->first();
    expect($r->user_id)->toBe($this->kid->id)
        ->and($r->reward_id)->toBe($this->reward->id)
        ->and($r->status)->toBe(RedemptionStatus::Requested);

    Event::assertDispatched(RewardRequested::class, fn ($e) => $e->redemptionId === $r->id);
});

it('rejects when available balance is insufficient', function () {
    // Kid has 4 points; reward costs 10.
    PointsLedgerEntry::factory()->credit(4)->create(['user_id' => $this->kid->id]);
    Auth::loginUsingId($this->kid->id);

    Livewire::test(Catalog::class)
        ->call('request', $this->reward->id)
        ->assertHasErrors('request');
});

it('reserved points block double-spending', function () {
    // Kid has 15 points; requests reward1 (10) — reserves 10; tries reward2 (10) — must fail.
    PointsLedgerEntry::factory()->credit(15)->create(['user_id' => $this->kid->id]);
    Auth::loginUsingId($this->kid->id);
    $reward2 = Reward::factory()->create(['cost_points' => 10, 'active' => true]);

    Livewire::test(Catalog::class)->call('request', $this->reward->id)->assertHasNoErrors();
    Livewire::test(Catalog::class)->call('request', $reward2->id)->assertHasErrors('request');
});
