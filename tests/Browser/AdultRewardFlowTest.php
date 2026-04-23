<?php

use App\Models\Reward;
use Laravel\Dusk\Browser;

beforeEach(function () {
    $this->resetDuskData();
    $this->adult = $this->seedAdult();
    $this->device = $this->seedPersonalDevice($this->adult);
    $this->cookieName = config('skynet.device.cookie_name');
    $this->cookieValue = $this->deviceCookieValue($this->device);
});

it('adult can load /rewards and create a reward', function () {
    $this->browse(function (Browser $b) {
        $b->visit('/')
            ->addCookie($this->cookieName, $this->cookieValue, null, ['secure' => false])
            ->loginAs($this->adult)
            ->visit('/rewards')
            ->assertSee('Rewards')
            ->assertSee('New reward')
            ->type('@reward-title', 'Test Dusk Reward')
            ->type('@reward-cost', '15')
            ->press('Create')
            ->waitForText('Test Dusk Reward');
    });

    expect(Reward::where('title', 'Test Dusk Reward')->first())
        ->not->toBeNull()
        ->and(Reward::where('title', 'Test Dusk Reward')->first()->cost_points)->toBe(15);
});
