<?php

use App\Models\User;
use App\Policies\LedgerPolicy;

beforeEach(function () {
    $this->policy = new LedgerPolicy();
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
});

it('allows adults to adjust any user', function () {
    expect($this->policy->adjust($this->adult, $this->kid))->toBeTrue()
        ->and($this->policy->adjust($this->adult, User::factory()->adult()->create()))->toBeTrue();
});

it('forbids kids from adjusting', function () {
    expect($this->policy->adjust($this->kid, $this->kid))->toBeFalse()
        ->and($this->policy->adjust($this->kid, $this->adult))->toBeFalse();
});
