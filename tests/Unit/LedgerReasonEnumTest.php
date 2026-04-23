<?php

use App\Enums\LedgerReason;

it('has four cases', function () {
    expect(LedgerReason::cases())->toHaveCount(4);
    expect(LedgerReason::ChoreCompleted->value)->toBe('chore_completed');
    expect(LedgerReason::ChoreUncompleted->value)->toBe('chore_uncompleted');
    expect(LedgerReason::RewardRedeemed->value)->toBe('reward_redeemed');
    expect(LedgerReason::Adjustment->value)->toBe('adjustment');
});
