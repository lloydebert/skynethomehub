<?php

use App\Enums\RedemptionStatus;
use App\Events\RewardFulfilled;
use App\Livewire\Rewards\Fulfillment;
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

it('lists approved-but-unfulfilled redemptions and marks them fulfilled', function () {
    $reward = Reward::factory()->create(['cost_points' => 5]);
    $r = RewardRedemption::factory()->for($this->kid)->for($reward)->approved($this->adult)->create();

    Event::fake([RewardFulfilled::class]);

    $test = Livewire::test(Fulfillment::class);
    expect($test->viewData('approved'))->toHaveCount(1);

    $test->call('fulfill', $r->id)->assertHasNoErrors();

    expect($r->fresh()->status)->toBe(RedemptionStatus::Fulfilled);
    Event::assertDispatched(RewardFulfilled::class, fn ($e) => $e->redemptionId === $r->id);
});
