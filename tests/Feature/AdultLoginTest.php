<?php

use App\Models\User;

beforeEach(function () {
    $this->seed(\Database\Seeders\SystemUserSeeder::class);
    $this->seed(\Database\Seeders\DefaultSettingsSeeder::class);
    $this->seed(\Database\Seeders\EventCategorySeeder::class);
});

it('logs an adult in with correct credentials', function () {
    $adult = User::factory()->adult()->create([
        'email' => 'mom@example.com',
        'password' => 'correct-horse-battery',
    ]);

    $this->post('/login', [
        'email' => 'mom@example.com',
        'password' => 'correct-horse-battery',
    ])->assertRedirect('/register-device');

    $this->assertAuthenticatedAs($adult);
});

it('rejects login for a kid (no password to attempt)', function () {
    User::factory()->kid(pin: '1234')->create(['name' => 'Jake']);

    $this->post('/login', [
        'email' => 'jake@nope.com',
        'password' => 'anything',
    ])->assertSessionHasErrors(['email']);

    $this->assertGuest();
});

it('no longer exposes the register route', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [])->assertNotFound();
});
