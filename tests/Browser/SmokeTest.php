<?php

use Laravel\Dusk\Browser;

it('boots the app and lands on the setup wizard when no humans exist', function () {
    $this->browse(function (Browser $b) {
        $b->visit('/')
            ->waitForLocation('/setup')
            ->assertSee('SkyNet');
    });
});
