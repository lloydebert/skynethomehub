<?php

use App\Enums\UserRole;

it('has three cases: adult, kid, system', function () {
    expect(UserRole::cases())->toHaveCount(3);
    expect(UserRole::Adult->value)->toBe('adult');
    expect(UserRole::Kid->value)->toBe('kid');
    expect(UserRole::System->value)->toBe('system');
});

it('classifies which roles can authenticate', function () {
    expect(UserRole::Adult->canAuthenticate())->toBeTrue();
    expect(UserRole::Kid->canAuthenticate())->toBeFalse();
    expect(UserRole::System->canAuthenticate())->toBeFalse();
});

it('classifies which roles appear in avatar pickers', function () {
    expect(UserRole::Adult->isHuman())->toBeTrue();
    expect(UserRole::Kid->isHuman())->toBeTrue();
    expect(UserRole::System->isHuman())->toBeFalse();
});
