<?php

use App\Models\User;
use App\Policies\ChoreTemplatePolicy;

beforeEach(function () {
    $this->policy = new ChoreTemplatePolicy();
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
});

it('lets anyone viewAny templates', function () {
    expect($this->policy->viewAny($this->adult))->toBeTrue()
        ->and($this->policy->viewAny($this->kid))->toBeTrue();
});

it('only adults can create/update/delete templates', function () {
    expect($this->policy->create($this->adult))->toBeTrue()
        ->and($this->policy->create($this->kid))->toBeFalse()
        ->and($this->policy->update($this->adult, new \App\Models\ChoreTemplate))->toBeTrue()
        ->and($this->policy->update($this->kid, new \App\Models\ChoreTemplate))->toBeFalse()
        ->and($this->policy->delete($this->adult, new \App\Models\ChoreTemplate))->toBeTrue()
        ->and($this->policy->delete($this->kid, new \App\Models\ChoreTemplate))->toBeFalse();
});
