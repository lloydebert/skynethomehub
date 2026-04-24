<?php

use App\Livewire\Kiosk\PinGateModal;
use App\Models\User;
use Livewire\Livewire;

it('starts hidden with no action or payload', function () {
    Livewire::test(PinGateModal::class)
        ->assertSet('visible', false)
        ->assertSet('action', null)
        ->assertSet('userId', null)
        ->assertSet('payload', []);
});

it('opens on kiosk:pin-required and captures the triple', function () {
    $user = User::factory()->create();

    Livewire::test(PinGateModal::class)
        ->dispatch('kiosk:pin-required',
            action: 'reward.request',
            payload: ['rewardId' => 7],
            userId: $user->id)
        ->assertSet('visible', true)
        ->assertSet('action', 'reward.request')
        ->assertSet('payload', ['rewardId' => 7])
        ->assertSet('userId', $user->id);
});

it('closes on a matching pin.verified and emits kiosk:pin-cleared carrying the verified userId', function () {
    $user = User::factory()->create();

    Livewire::test(PinGateModal::class)
        ->dispatch('kiosk:pin-required',
            action: 'chore.uncomplete',
            payload: ['choreId' => 42],
            userId: $user->id)
        ->dispatch('pin.verified', userId: $user->id)
        ->assertSet('visible', false)
        ->assertSet('action', null)
        ->assertSet('payload', [])
        ->assertDispatched('kiosk:pin-cleared',
            action: 'chore.uncomplete',
            payload: ['choreId' => 42],
            userId: $user->id);
});

it('ignores a second kiosk:pin-required while already visible', function () {
    $user = User::factory()->create();

    Livewire::test(PinGateModal::class)
        ->dispatch('kiosk:pin-required',
            action: 'reward.request',
            payload: ['rewardId' => 7],
            userId: $user->id)
        ->dispatch('kiosk:pin-required',
            action: 'chore.uncomplete',
            payload: ['choreId' => 99],
            userId: $user->id)
        ->assertSet('action', 'reward.request')
        ->assertSet('payload', ['rewardId' => 7]);
});

it('ignores pin.verified for a non-matching userId', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Livewire::test(PinGateModal::class)
        ->dispatch('kiosk:pin-required',
            action: 'reward.request',
            payload: ['rewardId' => 1],
            userId: $user->id)
        ->dispatch('pin.verified', userId: $other->id)
        ->assertSet('visible', true)
        ->assertSet('action', 'reward.request')
        ->assertNotDispatched('kiosk:pin-cleared');
});

it('cancel closes without re-emitting', function () {
    $user = User::factory()->create();

    Livewire::test(PinGateModal::class)
        ->dispatch('kiosk:pin-required',
            action: 'event.create',
            payload: ['formData' => ['title' => 'x']],
            userId: $user->id)
        ->call('cancel')
        ->assertSet('visible', false)
        ->assertSet('action', null)
        ->assertSet('payload', [])
        ->assertNotDispatched('kiosk:pin-cleared');
});
