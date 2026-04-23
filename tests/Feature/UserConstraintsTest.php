<?php

use App\Enums\UserRole;
use App\Models\User;

it('creates an adult with email and password', function () {
    $user = User::factory()->adult()->create();

    expect($user->role)->toBe(UserRole::Adult);
    expect($user->email)->not->toBeNull();
    expect($user->password)->not->toBeNull();
    expect($user->avatar_color)->toMatch('/^#[0-9a-fA-F]{6}$/');
    expect($user->avatar_emoji)->not->toBeEmpty();
});

it('creates a kid with a hashed pin and no email', function () {
    $user = User::factory()->kid(pin: '1234')->create();

    expect($user->role)->toBe(UserRole::Kid);
    expect($user->email)->toBeNull();
    expect($user->password)->toBeNull();
    expect($user->pin)->not->toBe('1234');
    expect($user->verifyPin('1234'))->toBeTrue();
    expect($user->verifyPin('0000'))->toBeFalse();
});

it('creates the system user without authentication material', function () {
    $user = User::factory()->system()->create(['name' => 'Unassigned']);

    expect($user->role)->toBe(UserRole::System);
    expect($user->email)->toBeNull();
    expect($user->password)->toBeNull();
    expect($user->pin)->toBeNull();
});

it('rejects an adult saved without email', function () {
    expect(fn () => User::factory()->adult()->create(['email' => null]))
        ->toThrow(\InvalidArgumentException::class);
});

it('rejects a kid saved with an email', function () {
    expect(fn () => User::factory()->kid()->create(['email' => 'x@y.z']))
        ->toThrow(\InvalidArgumentException::class);
});
