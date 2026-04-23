<?php

use App\Enums\CadenceType;

it('has four cases', function () {
    expect(CadenceType::cases())->toHaveCount(4);
    expect(CadenceType::Daily->value)->toBe('daily');
    expect(CadenceType::Weekdays->value)->toBe('weekdays');
    expect(CadenceType::Weekly->value)->toBe('weekly');
    expect(CadenceType::EveryNDays->value)->toBe('every_n_days');
});
