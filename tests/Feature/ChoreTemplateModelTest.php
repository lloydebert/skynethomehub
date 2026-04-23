<?php

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use App\Models\ChoreTemplate;
use App\Models\User;

it('creates a fixed-assignment daily template', function () {
    $kid = User::factory()->kid()->create();

    $template = ChoreTemplate::factory()->create([
        'title' => 'Feed the dog',
        'points' => 5,
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $kid->id],
    ]);

    expect($template->title)->toBe('Feed the dog')
        ->and($template->points)->toBe(5)
        ->and($template->cadence_type)->toBe(CadenceType::Daily)
        ->and($template->assignment_type)->toBe(AssignmentType::Fixed)
        ->and($template->assignment_config)->toBe(['user_id' => $kid->id])
        ->and($template->active)->toBeTrue();
});

it('creates a rotation weekly template', function () {
    [$a, $b, $c] = User::factory()->count(3)->kid()->create();

    $template = ChoreTemplate::factory()->rotation([$a->id, $b->id, $c->id])->create([
        'title' => 'Take out recycling',
        'points' => 10,
        'cadence_type' => CadenceType::Weekly->value,
        'cadence_config' => ['day_of_week' => 'thursday'],
    ]);

    expect($template->assignment_type)->toBe(AssignmentType::Rotation)
        ->and($template->assignment_config['rotation'])->toBe([$a->id, $b->id, $c->id])
        ->and($template->cadence_config['day_of_week'])->toBe('thursday');
});
