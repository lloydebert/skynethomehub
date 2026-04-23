<?php

use App\Livewire\Kiosk\PinPrompt;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

beforeEach(function () {
    Cache::flush();
});

it('confirms a correct pin', function () {
    $kid = User::factory()->kid(pin: '1234')->create();

    Livewire::test(PinPrompt::class, ['userId' => $kid->id])
        ->set('pin', '1234')
        ->call('verify')
        ->assertDispatched('pin.verified', userId: $kid->id);
});

it('rejects an incorrect pin and counts failures', function () {
    $kid = User::factory()->kid(pin: '1234')->create();

    Livewire::test(PinPrompt::class, ['userId' => $kid->id])
        ->set('pin', '0000')
        ->call('verify')
        ->assertHasErrors(['pin'])
        ->assertNotDispatched('pin.verified');
});

it('locks out after 5 consecutive failures', function () {
    $kid = User::factory()->kid(pin: '1234')->create();

    $component = Livewire::test(PinPrompt::class, ['userId' => $kid->id]);

    for ($i = 1; $i <= 5; $i++) {
        $component->set('pin', '0000')->call('verify');
    }

    $component->set('pin', '1234')->call('verify')
        ->assertHasErrors(['pin'])
        ->assertNotDispatched('pin.verified');
});

it('returns false for users with no pin', function () {
    $kid = User::factory()->kid()->create();

    Livewire::test(PinPrompt::class, ['userId' => $kid->id])
        ->set('pin', '0000')
        ->call('verify')
        ->assertHasErrors(['pin']);
});
