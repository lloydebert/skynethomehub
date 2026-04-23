<?php

use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use App\Policies\RedemptionPolicy;
use App\Services\SettingsService;

beforeEach(function () {
    $this->policy = new RedemptionPolicy(app(SettingsService::class));
    $this->settings = app(SettingsService::class);
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
});

it('lets a kid request when setting is on and request is for self', function () {
    $this->settings->set('chores.kids_can_request_rewards', true);
    $reward = Reward::factory()->create();
    expect($this->policy->request($this->kid, $reward, $this->kid))->toBeTrue();
});

it('denies a kid request when setting is off', function () {
    $this->settings->set('chores.kids_can_request_rewards', false);
    $reward = Reward::factory()->create();
    expect($this->policy->request($this->kid, $reward, $this->kid))->toBeFalse();
});

it('denies a kid requesting for another kid', function () {
    $this->settings->set('chores.kids_can_request_rewards', true);
    $reward = Reward::factory()->create();
    $other = User::factory()->kid()->create();
    expect($this->policy->request($this->kid, $reward, $other))->toBeFalse();
});

it('adults can request for anyone', function () {
    $reward = Reward::factory()->create();
    expect($this->policy->request($this->adult, $reward, $this->kid))->toBeTrue();
});

it('only adults decide or fulfill', function () {
    $reward = Reward::factory()->create();
    $redemption = RewardRedemption::factory()->for($this->kid)->for($reward)->create();

    expect($this->policy->decide($this->adult, $redemption))->toBeTrue()
        ->and($this->policy->decide($this->kid, $redemption))->toBeFalse()
        ->and($this->policy->fulfill($this->adult, $redemption))->toBeTrue()
        ->and($this->policy->fulfill($this->kid, $redemption))->toBeFalse();
});

it('kid viewOwn but not viewAll', function () {
    $reward = Reward::factory()->create();
    $ownR = RewardRedemption::factory()->for($this->kid)->for($reward)->create();
    $otherR = RewardRedemption::factory()->for(User::factory()->kid()->create())->for($reward)->create();

    expect($this->policy->view($this->kid, $ownR))->toBeTrue()
        ->and($this->policy->view($this->kid, $otherR))->toBeFalse()
        ->and($this->policy->view($this->adult, $otherR))->toBeTrue();
});
