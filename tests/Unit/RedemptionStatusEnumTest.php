<?php

use App\Enums\RedemptionStatus;

it('has four cases', function () {
    expect(RedemptionStatus::cases())->toHaveCount(4);
    expect(RedemptionStatus::Requested->value)->toBe('requested');
    expect(RedemptionStatus::Approved->value)->toBe('approved');
    expect(RedemptionStatus::Denied->value)->toBe('denied');
    expect(RedemptionStatus::Fulfilled->value)->toBe('fulfilled');
});
