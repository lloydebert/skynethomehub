<?php

namespace Database\Factories;

use App\Models\GroceryItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroceryItemFactory extends Factory
{
    protected $model = GroceryItem::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Milk', 'Eggs', 'Bread', 'Apples', 'Rice', 'Chicken', 'Pasta', 'Yogurt']),
            'added_by_user_id' => User::factory()->adult(),
            'completed_by_user_id' => null,
            'completed_at' => null,
        ];
    }

    public function completed(?User $by = null): static
    {
        return $this->state(function (array $attrs) use ($by) {
            return [
                'completed_at' => now(),
                'completed_by_user_id' => $by?->id ?? User::factory()->adult(),
            ];
        });
    }
}
