<?php

use App\Enums\LedgerReason;
use App\Models\User;
use App\Services\PointsLedger;

beforeEach(function () {
    $this->ledger = app(PointsLedger::class);
    $this->kid = User::factory()->kid()->create();
});

it('credits positive delta and computes balance', function () {
    $this->ledger->credit($this->kid, 5, LedgerReason::ChoreCompleted, 1);
    $this->ledger->credit($this->kid, 3, LedgerReason::ChoreCompleted, 2);

    expect($this->ledger->balance($this->kid))->toBe(8);
});

it('debits (stores negative delta) and reduces balance', function () {
    $this->ledger->credit($this->kid, 10, LedgerReason::ChoreCompleted, 1);
    $this->ledger->debit($this->kid, 6, LedgerReason::RewardRedeemed, 42);

    expect($this->ledger->balance($this->kid))->toBe(4);
});

it('rejects zero or negative amount to credit()', function () {
    expect(fn () => $this->ledger->credit($this->kid, 0, LedgerReason::ChoreCompleted, 1))
        ->toThrow(\InvalidArgumentException::class);
    expect(fn () => $this->ledger->credit($this->kid, -3, LedgerReason::ChoreCompleted, 1))
        ->toThrow(\InvalidArgumentException::class);
});

it('rejects zero or negative amount to debit()', function () {
    expect(fn () => $this->ledger->debit($this->kid, 0, LedgerReason::RewardRedeemed, 1))
        ->toThrow(\InvalidArgumentException::class);
    expect(fn () => $this->ledger->debit($this->kid, -3, LedgerReason::RewardRedeemed, 1))
        ->toThrow(\InvalidArgumentException::class);
});

it('adjustment rows support negative deltas when using the adjust() sugar', function () {
    $this->ledger->credit($this->kid, 10, LedgerReason::ChoreCompleted, 1);
    $this->ledger->adjust($this->kid, -4, 'Lost remote', 99);

    expect($this->ledger->balance($this->kid))->toBe(6);
});

it('available equals balance when no reserved redemptions exist', function () {
    $this->ledger->credit($this->kid, 7, LedgerReason::ChoreCompleted, 1);
    expect($this->ledger->available($this->kid))->toBe(7)
        ->and($this->ledger->reserved($this->kid))->toBe(0);
});
