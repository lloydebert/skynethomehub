<?php

use App\Models\Chore;
use App\Models\PointsLedgerEntry;
use App\Services\PointsLedger;
use Laravel\Dusk\Browser;

beforeEach(function () {
    $this->resetDuskData();
    $this->adult = $this->seedAdult();
    $this->kid = $this->seedKid(['name' => 'LedgerKid']);
    $this->device = $this->seedPersonalDevice($this->adult);
    Chore::factory()->for($this->kid, 'assignee')->create([
        'title' => 'Dusk Clear Dishes',
        'points' => 7,
        'due_at' => now()->endOfDay(),
    ]);
    $this->cookieName = config('skynet.device.cookie_name');
    $this->cookieValue = $this->deviceCookieValue($this->device);
});

it('adult clicks Done on a chore and the kid ledger reflects the credit', function () {
    $this->browse(function (Browser $b) {
        $b->visit('/')
            ->addCookie($this->cookieName, $this->cookieValue, null, ['secure' => false])
            ->loginAs($this->adult)
            ->visit('/chores')
            ->assertSee('Dusk Clear Dishes')
            ->press('Done')
            ->waitForText('Undo');
    });

    expect(app(PointsLedger::class)->balance($this->kid))->toBe(7);
    expect(PointsLedgerEntry::where('user_id', $this->kid->id)->sum('delta'))->toBe(7);
});
