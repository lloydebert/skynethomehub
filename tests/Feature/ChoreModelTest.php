<?php

use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;

it('creates a chore with template + assignee', function () {
    $kid = User::factory()->kid()->create();
    $template = ChoreTemplate::factory()->create();

    $chore = Chore::factory()->for($template, 'template')->for($kid, 'assignee')->create([
        'title' => 'Clear dishes',
        'points' => 5,
    ]);

    expect($chore->template->id)->toBe($template->id)
        ->and($chore->assignee->id)->toBe($kid->id)
        ->and($chore->title)->toBe('Clear dishes')
        ->and($chore->points)->toBe(5)
        ->and($chore->completed_at)->toBeNull();
});

it('supports ad-hoc chores with no template', function () {
    $kid = User::factory()->kid()->create();

    $chore = Chore::factory()->for($kid, 'assignee')->create([
        'chore_template_id' => null,
        'title' => 'Help move the couch',
        'points' => 15,
    ]);

    expect($chore->template)->toBeNull()
        ->and($chore->title)->toBe('Help move the couch');
});

it('isOverdue returns true when due_at in past and not completed', function () {
    $chore = Chore::factory()->create([
        'due_at' => now()->subDay(),
        'completed_at' => null,
    ]);
    expect($chore->isOverdue())->toBeTrue();

    $chore->update(['completed_at' => now()]);
    expect($chore->fresh()->isOverdue())->toBeFalse();
});
