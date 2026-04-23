<?php

use App\Models\GroceryItem;
use App\Models\User;
use App\Policies\GroceryItemPolicy;
use App\Services\SettingsService;

beforeEach(function () {
    $this->policy = app(GroceryItemPolicy::class);
    $this->settings = app(SettingsService::class);
});

it('lets any role view grocery items', function () {
    $adult = User::factory()->adult()->create();
    $kid = User::factory()->kid()->create();

    expect($this->policy->viewAny($adult))->toBeTrue()
        ->and($this->policy->viewAny($kid))->toBeTrue();
});

it('always lets adults add items', function () {
    $this->settings->set('grocery.kids_can_add', false);
    $adult = User::factory()->adult()->create();
    expect($this->policy->create($adult))->toBeTrue();
});

it('gates kid adds on settings.grocery.kids_can_add', function () {
    $kid = User::factory()->kid()->create();

    $this->settings->set('grocery.kids_can_add', true);
    expect($this->policy->create($kid))->toBeTrue();

    $this->settings->set('grocery.kids_can_add', false);
    expect($this->policy->create($kid))->toBeFalse();
});

it('lets anyone complete or reopen', function () {
    $kid = User::factory()->kid()->create();
    $adult = User::factory()->adult()->create();
    $item = GroceryItem::factory()->for($adult, 'addedBy')->create();

    expect($this->policy->complete($kid, $item))->toBeTrue()
        ->and($this->policy->complete($adult, $item))->toBeTrue()
        ->and($this->policy->reopen($kid, $item))->toBeTrue()
        ->and($this->policy->reopen($adult, $item))->toBeTrue();
});
