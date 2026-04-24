<?php

use App\Enums\RedemptionStatus;
use App\Enums\UserRole;
use App\Livewire\Grocery\QuickAdd;
use App\Livewire\Rewards\Adjustment;
use App\Livewire\Rewards\Approvals;
use App\Livewire\Rewards\Catalog;
use App\Livewire\Rewards\Fulfillment;
use App\Models\Device;
use App\Models\GroceryItem;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
    $this->device = Device::factory()->personal($this->adult)->create(['name' => 'Personal']);
    $cookie = Crypt::encryptString(json_encode(['device_id' => $this->device->id]));
    $this->withCookie(config('skynet.device.cookie_name'), $cookie);
    $this->actingAs($this->adult);
});

it('Catalog::request emits a success toast after a successful request', function () {
    $reward = Reward::factory()->create(['cost_points' => 1, 'active' => true]);
    \App\Services\PointsLedger::class; // warm autoload
    app(\App\Services\PointsLedger::class)->credit($this->kid, 10, \App\Enums\LedgerReason::Adjustment, null, 'test');

    Livewire::actingAs($this->kid)
        ->test(Catalog::class)
        ->call('request', $reward->id)
        ->assertDispatched('toast', type: 'success', message: 'Request sent for approval.');
});

it('QuickAdd emits a warn toast on a duplicate open item', function () {
    GroceryItem::create(['name' => 'milk', 'added_by_user_id' => $this->adult->id]);

    Livewire::test(QuickAdd::class)
        ->set('input', 'milk')
        ->call('submit')
        ->assertDispatched('toast', type: 'warn', message: 'Already on the list.');
});

it('Approvals::deny emits an info toast', function () {
    $reward = Reward::factory()->create(['cost_points' => 1]);
    $redemption = RewardRedemption::create([
        'user_id' => $this->kid->id,
        'reward_id' => $reward->id,
        'status' => RedemptionStatus::Requested->value,
        'requested_at' => now(),
    ]);

    Livewire::actingAs($this->adult)
        ->test(Approvals::class)
        ->call('deny', $redemption->id)
        ->assertDispatched('toast', type: 'info', message: 'Request denied.');
});

it('Approvals::approve emits a success toast', function () {
    $reward = Reward::factory()->create(['cost_points' => 1]);
    app(\App\Services\PointsLedger::class)
        ->credit($this->kid, 5, \App\Enums\LedgerReason::Adjustment, null, 'seed');
    $redemption = RewardRedemption::create([
        'user_id' => $this->kid->id,
        'reward_id' => $reward->id,
        'status' => RedemptionStatus::Requested->value,
        'requested_at' => now(),
    ]);

    Livewire::actingAs($this->adult)
        ->test(Approvals::class)
        ->call('approve', $redemption->id)
        ->assertDispatched('toast', type: 'success', message: 'Request approved.');
});

it('Fulfillment::fulfill emits a success toast', function () {
    $reward = Reward::factory()->create(['cost_points' => 1]);
    $redemption = RewardRedemption::create([
        'user_id' => $this->kid->id,
        'reward_id' => $reward->id,
        'status' => RedemptionStatus::Approved->value,
        'requested_at' => now(),
        'decided_at' => now(),
        'decided_by_user_id' => $this->adult->id,
    ]);

    Livewire::actingAs($this->adult)
        ->test(Fulfillment::class)
        ->call('fulfill', $redemption->id)
        ->assertDispatched('toast', type: 'success', message: 'Marked as fulfilled.');
});

it('Adjustment::save emits a success toast', function () {
    Livewire::actingAs($this->adult)
        ->test(Adjustment::class, ['targetUserId' => $this->kid->id])
        ->set('delta', 5)
        ->set('note', 'test bonus')
        ->call('save')
        ->assertDispatched('toast', type: 'success', message: 'Points adjusted.');
});
