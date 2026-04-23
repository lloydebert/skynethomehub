<?php

use App\Models\Reward;
use App\Models\User;
use App\Policies\RewardPolicy;

beforeEach(function () {
    $this->policy = new RewardPolicy();
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
});

it('lets anyone view the catalog', function () {
    expect($this->policy->viewAny($this->adult))->toBeTrue()
        ->and($this->policy->viewAny($this->kid))->toBeTrue();
});

it('only adults can CUD rewards', function () {
    $reward = new Reward();
    expect($this->policy->create($this->adult))->toBeTrue()
        ->and($this->policy->create($this->kid))->toBeFalse()
        ->and($this->policy->update($this->adult, $reward))->toBeTrue()
        ->and($this->policy->update($this->kid, $reward))->toBeFalse()
        ->and($this->policy->delete($this->adult, $reward))->toBeTrue()
        ->and($this->policy->delete($this->kid, $reward))->toBeFalse();
});
