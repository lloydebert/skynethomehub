<?php

use App\Enums\AssignmentType;

it('has two cases', function () {
    expect(AssignmentType::cases())->toHaveCount(2);
    expect(AssignmentType::Fixed->value)->toBe('fixed');
    expect(AssignmentType::Rotation->value)->toBe('rotation');
});
