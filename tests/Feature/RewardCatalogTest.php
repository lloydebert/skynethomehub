<?php

use App\Livewire\Rewards\Catalog;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
});

it('adult creates a reward', function () {
    Auth::login($this->adult);
    Livewire::test(Catalog::class)
        ->set('form.title', '30 min screen time')
        ->set('form.description', 'Any device, any game (with parent approval).')
        ->set('form.cost_points', 10)
        ->call('save')
        ->assertHasNoErrors();

    $reward = Reward::latest('id')->first();
    expect($reward->title)->toBe('30 min screen time')
        ->and($reward->cost_points)->toBe(10)
        ->and($reward->active)->toBeTrue();
});

it('kid cannot create a reward', function () {
    $kid = User::factory()->kid()->create();
    app('request')->attributes->set('acting_user', $kid);

    Livewire::test(Catalog::class)
        ->set('form.title', 'Candy')
        ->set('form.cost_points', 1)
        ->call('save')
        ->assertForbidden();
});

it('deactivate hides reward from kid view (active = false)', function () {
    $reward = Reward::factory()->create(['active' => true]);
    Auth::login($this->adult);

    Livewire::test(Catalog::class)->call('deactivate', $reward->id);

    expect($reward->fresh()->active)->toBeFalse();
});
