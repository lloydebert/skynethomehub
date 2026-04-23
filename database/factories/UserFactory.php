<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'role' => UserRole::Adult->value,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => 'password',
            'pin' => null,
            'avatar_color' => '#' . Str::padLeft(dechex(random_int(0, 0xFFFFFF)), 6, '0'),
            'avatar_emoji' => fake()->randomElement(['🐶', '🐱', '🦊', '🐻', '🐼', '🦄']),
            'birthday' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function adult(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Adult->value,
        ]);
    }

    public function kid(?string $pin = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Kid->value,
            'email' => null,
            'email_verified_at' => null,
            'password' => null,
            'pin' => $pin,
        ]);
    }

    public function system(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::System->value,
            'email' => null,
            'email_verified_at' => null,
            'password' => null,
            'pin' => null,
        ]);
    }
}
