<?php

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;
use Carbon\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-05-11 00:06:00');
});

afterEach(fn () => Carbon::setTestNow());

it('populates the 7-day window on first run', function () {
    $kid = User::factory()->kid()->create();
    ChoreTemplate::factory()->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $kid->id],
    ]);

    $this->artisan('chores:generate')
        ->expectsOutputToContain('7 chore')
        ->assertOk();

    expect(Chore::count())->toBe(7);
});

it('is idempotent across repeated invocations', function () {
    $kid = User::factory()->kid()->create();
    ChoreTemplate::factory()->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $kid->id],
    ]);

    $this->artisan('chores:generate')->assertOk();
    $this->artisan('chores:generate')->expectsOutputToContain('0 chore')->assertOk();

    expect(Chore::count())->toBe(7);
});
