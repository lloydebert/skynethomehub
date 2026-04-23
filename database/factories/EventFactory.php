<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+0 days', '+21 days');
        $end = (clone $start)->modify('+1 hour');

        return [
            'title' => fake()->randomElement(['Dentist', 'Soccer practice', 'Family movie', 'School play', 'Grocery run']),
            'description' => null,
            'start_at' => $start,
            'end_at' => $end,
            'all_day' => false,
            'location' => null,
            'category_id' => EventCategory::inRandomOrder()->first()?->id,
            'created_by_user_id' => User::factory()->adult(),
        ];
    }

    public function allDay(): static
    {
        return $this->state(function (array $attrs) {
            $date = \Carbon\Carbon::parse($attrs['start_at'])->startOfDay();
            return [
                'all_day' => true,
                'start_at' => $date,
                'end_at' => $date->copy()->endOfDay(),
            ];
        });
    }

    public function multiDay(int $days = 2): static
    {
        return $this->state(function (array $attrs) use ($days) {
            return [
                'start_at' => \Carbon\Carbon::parse($attrs['start_at']),
                'end_at' => \Carbon\Carbon::parse($attrs['start_at'])->addDays($days),
            ];
        });
    }
}
