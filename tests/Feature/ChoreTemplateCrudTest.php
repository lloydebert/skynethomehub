<?php

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use App\Livewire\Chores\Templates;
use App\Models\ChoreTemplate;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    Auth::login($this->adult);
});

it('creates a fixed daily template', function () {
    $kid = User::factory()->kid()->create();

    Livewire::test(Templates::class)
        ->set('form.title', 'Feed dog')
        ->set('form.points', 5)
        ->set('form.cadence_type', CadenceType::Daily->value)
        ->set('form.assignment_type', AssignmentType::Fixed->value)
        ->set('form.assignment_user_id', $kid->id)
        ->call('save')
        ->assertHasNoErrors();

    $t = ChoreTemplate::latest('id')->first();
    expect($t->title)->toBe('Feed dog')
        ->and($t->points)->toBe(5)
        ->and($t->assignment_config)->toBe(['user_id' => $kid->id])
        ->and($t->active)->toBeTrue();
});

it('creates a rotation weekly template', function () {
    [$a, $b, $c] = User::factory()->count(3)->kid()->create();

    Livewire::test(Templates::class)
        ->set('form.title', 'Take out trash')
        ->set('form.points', 10)
        ->set('form.cadence_type', CadenceType::Weekly->value)
        ->set('form.weekly_day', 'thursday')
        ->set('form.assignment_type', AssignmentType::Rotation->value)
        ->set('form.rotation', [$a->id, $b->id, $c->id])
        ->call('save')
        ->assertHasNoErrors();

    $t = ChoreTemplate::latest('id')->first();
    expect($t->cadence_config)->toBe(['day_of_week' => 'thursday'])
        ->and($t->assignment_config['rotation'])->toBe([$a->id, $b->id, $c->id]);
});

it('soft-deactivates a template (active = false)', function () {
    $template = ChoreTemplate::factory()->create(['active' => true]);

    Livewire::test(Templates::class)->call('deactivate', $template->id);

    expect($template->fresh()->active)->toBeFalse();
});

it('blocks non-adult actors', function () {
    Auth::logout();
    $kid = User::factory()->kid()->create();
    app('request')->attributes->set('acting_user', $kid);

    Livewire::test(Templates::class)
        ->set('form.title', 'Sneaky')
        ->set('form.points', 99)
        ->call('save')
        ->assertForbidden();
});
