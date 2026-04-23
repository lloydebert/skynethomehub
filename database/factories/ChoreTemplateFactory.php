<?php

namespace Database\Factories;

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use App\Models\ChoreTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChoreTemplateFactory extends Factory
{
    protected $model = ChoreTemplate::class;

    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['Clear dishes', 'Feed dog', 'Take out trash', 'Set table', 'Make bed']),
            'description' => null,
            'points' => fake()->randomElement([5, 10, 15]),
            'category' => null,
            'cadence_type' => CadenceType::Daily->value,
            'cadence_config' => [],
            'assignment_type' => AssignmentType::Fixed->value,
            'assignment_config' => ['user_id' => User::factory()->kid()->create()->id],
            'active' => true,
        ];
    }

    public function rotation(array $userIds): static
    {
        return $this->state(fn () => [
            'assignment_type' => AssignmentType::Rotation->value,
            'assignment_config' => ['rotation' => array_values($userIds)],
        ]);
    }

    public function weekly(string $dayOfWeek): static
    {
        return $this->state(fn () => [
            'cadence_type' => CadenceType::Weekly->value,
            'cadence_config' => ['day_of_week' => strtolower($dayOfWeek)],
        ]);
    }

    public function everyNDays(int $n, ?string $anchorDate = null): static
    {
        return $this->state(fn () => [
            'cadence_type' => CadenceType::EveryNDays->value,
            'cadence_config' => array_filter(['n' => $n, 'anchor_date' => $anchorDate]),
        ]);
    }
}
