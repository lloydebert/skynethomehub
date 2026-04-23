<?php

use App\Enums\RedemptionStatus;
use App\Models\PointsLedgerEntry;
use App\Models\Reward;
use App\Models\RewardRedemption;
use Laravel\Dusk\Browser;

beforeEach(function () {
    $this->resetDuskData();
    $this->adult = $this->seedAdult();
    $this->kid = $this->seedKid(['name' => 'ApproveKid']);
    $this->device = $this->seedPersonalDevice($this->adult);
    PointsLedgerEntry::factory()->credit(20)->create(['user_id' => $this->kid->id]);
    $this->reward = Reward::factory()->create(['title' => 'Dusk Approve Reward', 'cost_points' => 10]);
    $this->redemption = RewardRedemption::factory()->for($this->kid)->for($this->reward)->create();
    $this->cookieName = config('skynet.device.cookie_name');
    $this->cookieValue = $this->deviceCookieValue($this->device);
});

it('adult approves a pending redemption via /rewards/approvals', function () {
    $this->browse(function (Browser $b) {
        $b->visit('/')
            ->addCookie($this->cookieName, $this->cookieValue, null, ['secure' => false])
            ->loginAs($this->adult)
            ->visit('/rewards/approvals')
            ->assertSee('ApproveKid')
            ->assertSee('Dusk Approve Reward')
            ->press('Approve')
            ->waitUntilMissingText('Dusk Approve Reward');
    });

    expect($this->redemption->fresh()->status)->toBe(RedemptionStatus::Approved);
    // A -10 debit should have been written against the kid.
    expect(PointsLedgerEntry::where('user_id', $this->kid->id)->where('delta', -10)->first())
        ->not->toBeNull();
});
