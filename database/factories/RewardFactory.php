<?php

namespace Database\Factories;

use App\Models\Reward;
use Illuminate\Database\Eloquent\Factories\Factory;

class RewardFactory extends Factory
{
    protected $model = Reward::class;

    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['30 min screen time', 'Movie night pick', 'Ice cream', 'Stay up 30 min late', 'New book']),
            'description' => null,
            'cost_points' => fake()->randomElement([5, 10, 20, 50]),
            'active' => true,
        ];
    }
}
