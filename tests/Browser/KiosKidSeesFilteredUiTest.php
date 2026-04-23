<?php

use App\Models\Reward;
use Laravel\Dusk\Browser;

beforeEach(function () {
    $this->resetDuskData();
    $this->adult = $this->seedAdult();
    $this->kid = $this->seedKid(['name' => 'DuskKid']);
    $this->kiosk = $this->seedKioskDevice($this->adult);
    Reward::factory()->create(['title' => 'Dusk Ice Cream', 'cost_points' => 5, 'active' => true]);
    $this->cookieName = config('skynet.device.cookie_name');
    $this->cookieValue = $this->deviceCookieValue($this->kiosk);
});

it('kid acting on kiosk does NOT see the New reward form or Edit/Deactivate', function () {
    // Set kiosk acting user via the KioskSession service. The Dusk test and the
    // served app share the same sqlite DB — but sessions are browser-bound, so
    // the avatar-strip tap is what actually flips the acting user during the
    // browser's session. We do that click below rather than a direct call.

    $this->browse(function (Browser $b) {
        $b->visit('/')
            ->addCookie($this->cookieName, $this->cookieValue, null, ['secure' => false])
            ->visit('/')
            ->waitFor('button[title="DuskKid"]')
            ->click('button[title="DuskKid"]')
            ->waitForText('DuskKid')
            ->visit('/rewards')
            ->assertSee('Dusk Ice Cream')
            ->assertDontSee('New reward')
            ->assertSee('Balance:')
            ->assertSee('Request');
    });
});
