<?php

namespace Database\Factories;

use App\Models\Chore;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChoreFactory extends Factory
{
    protected $model = Chore::class;

    public function definition(): array
    {
        return [
            'chore_template_id' => null,
            'title' => fake()->randomElement(['Clear dishes', 'Feed dog', 'Take out trash']),
            'points' => fake()->randomElement([5, 10]),
            'assigned_user_id' => User::factory()->kid(),
            'due_at' => now()->endOfDay(),
            'completed_at' => null,
            'completed_by_user_id' => null,
        ];
    }

    public function completed(?User $by = null): static
    {
        return $this->state(function (array $attrs) use ($by) {
            return [
                'completed_at' => now(),
                'completed_by_user_id' => $by?->id ?? $attrs['assigned_user_id'],
            ];
        });
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'due_at' => now()->subDay()->endOfDay(),
            'completed_at' => null,
        ]);
    }
}
