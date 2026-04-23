<?php

use App\Enums\CadenceType;
use App\Models\ChoreTemplate;
use App\Services\CadencePlanner;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->planner = new CadencePlanner();
    $this->start = CarbonImmutable::parse('2026-05-11'); // a Monday
    $this->end = $this->start->addDays(6);              // through Sunday
});

function cadenceTemplate(array $overrides = []): ChoreTemplate
{
    return ChoreTemplate::factory()->make(array_merge([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
    ], $overrides));
}

it('daily emits every date in the window', function () {
    $dates = $this->planner->datesFor(cadenceTemplate(), $this->start, $this->end);
    expect($dates)->toHaveCount(7);
    expect($dates[0]->toDateString())->toBe('2026-05-11');
    expect($dates[6]->toDateString())->toBe('2026-05-17');
});

it('weekdays emits Mon-Fri only', function () {
    $t = cadenceTemplate(['cadence_type' => CadenceType::Weekdays->value]);
    $dates = $this->planner->datesFor($t, $this->start, $this->end);
    expect(array_map(fn ($d) => $d->format('l'), $dates))
        ->toEqualCanonicalizing(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']);
});

it('weekly emits only the configured day_of_week', function () {
    $t = cadenceTemplate([
        'cadence_type' => CadenceType::Weekly->value,
        'cadence_config' => ['day_of_week' => 'thursday'],
    ]);
    $dates = $this->planner->datesFor($t, $this->start, $this->end);
    expect($dates)->toHaveCount(1);
    expect($dates[0]->toDateString())->toBe('2026-05-14'); // Thursday
});

it('every_n_days emits dates offset by n from anchor', function () {
    $t = cadenceTemplate([
        'cadence_type' => CadenceType::EveryNDays->value,
        'cadence_config' => ['n' => 3, 'anchor_date' => '2026-05-11'],
    ]);
    $dates = $this->planner->datesFor($t, $this->start, $this->end);
    expect(array_map(fn ($d) => $d->toDateString(), $dates))
        ->toBe(['2026-05-11', '2026-05-14', '2026-05-17']);
});

it('every_n_days without anchor defaults to template created_at date', function () {
    $t = cadenceTemplate([
        'cadence_type' => CadenceType::EveryNDays->value,
        'cadence_config' => ['n' => 2],
    ]);
    $t->created_at = CarbonImmutable::parse('2026-05-10'); // Sunday before window
    $dates = $this->planner->datesFor($t, $this->start, $this->end);
    expect(array_map(fn ($d) => $d->toDateString(), $dates))
        ->toBe(['2026-05-12', '2026-05-14', '2026-05-16']);
});
