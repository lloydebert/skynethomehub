<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'skynet.setup'])->get('/_test/setup', fn () => response('ok'));
});

it('redirects to /setup when no human users exist', function () {
    User::factory()->system()->create(['name' => 'Unassigned']);

    $this->get('/_test/setup')->assertRedirect('/setup');
});

it('allows through when at least one adult exists', function () {
    User::factory()->adult()->create();

    $this->get('/_test/setup')->assertOk();
});

it('does not redirect when already on /setup', function () {
    Route::middleware(['web', 'skynet.setup'])->get('/setup', fn () => response('wizard'));

    $this->get('/setup')->assertOk();
});
