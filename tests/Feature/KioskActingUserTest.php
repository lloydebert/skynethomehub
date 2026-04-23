<?php

use App\Livewire\Kiosk\AvatarStrip;
use App\Models\User;
use App\Services\KioskSession;
use Livewire\Livewire;

it('lists only human users', function () {
    User::factory()->adult()->create(['name' => 'Mom']);
    User::factory()->kid()->create(['name' => 'Jake']);
    User::factory()->system()->create(['name' => 'Unassigned']);

    Livewire::test(AvatarStrip::class)
        ->assertSeeText('Mom')
        ->assertSeeText('Jake')
        ->assertDontSeeText('Unassigned');
});

it('sets acting user when an avatar is selected', function () {
    $kid = User::factory()->kid()->create(['name' => 'Jake']);

    Livewire::test(AvatarStrip::class)
        ->call('select', $kid->id);

    expect(app(KioskSession::class)->actingUser()->id)->toBe($kid->id);
});

it('clears acting user via clear action', function () {
    $kid = User::factory()->kid()->create();
    app(KioskSession::class)->setActing($kid->id);

    Livewire::test(AvatarStrip::class)
        ->call('clear');

    expect(app(KioskSession::class)->actingUser())->toBeNull();
});

it('shows the currently acting user as selected', function () {
    $kid = User::factory()->kid()->create(['name' => 'Jake']);
    app(KioskSession::class)->setActing($kid->id);

    Livewire::test(AvatarStrip::class)
        ->assertSet('actingId', $kid->id);
});
