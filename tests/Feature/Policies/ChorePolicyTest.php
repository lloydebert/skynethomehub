<?php

use App\Models\Chore;
use App\Models\User;
use App\Policies\ChorePolicy;

beforeEach(function () {
    $this->policy = new ChorePolicy();
    $this->adult = User::factory()->adult()->create();
    $this->assignee = User::factory()->kid()->create();
    $this->otherKid = User::factory()->kid()->create();
});

it('lets anyone view', function () {
    $chore = Chore::factory()->for($this->assignee, 'assignee')->create();
    expect($this->policy->view($this->adult, $chore))->toBeTrue()
        ->and($this->policy->view($this->otherKid, $chore))->toBeTrue();
});

it('lets assignee or adult complete', function () {
    $chore = Chore::factory()->for($this->assignee, 'assignee')->create();

    expect($this->policy->complete($this->assignee, $chore))->toBeTrue()
        ->and($this->policy->complete($this->adult, $chore))->toBeTrue()
        ->and($this->policy->complete($this->otherKid, $chore))->toBeFalse();
});

it('lets adults un-complete any completed chore', function () {
    $chore = Chore::factory()->for($this->assignee, 'assignee')->completed()->create([
        'completed_at' => now()->subHour(), // outside 5-min window
    ]);

    expect($this->policy->uncomplete($this->adult, $chore))->toBeTrue()
        ->and($this->policy->uncomplete($this->otherKid, $chore))->toBeFalse()
        ->and($this->policy->uncomplete($this->assignee, $chore))->toBeFalse(); // past 5 min
});

it('lets assignee un-complete within 5-minute grace window', function () {
    $chore = Chore::factory()->for($this->assignee, 'assignee')->completed()->create([
        'completed_at' => now()->subMinutes(2),
    ]);

    expect($this->policy->uncomplete($this->assignee, $chore))->toBeTrue();
});

it('refuses to un-complete a chore that is not completed', function () {
    $chore = Chore::factory()->for($this->assignee, 'assignee')->create(['completed_at' => null]);
    expect($this->policy->uncomplete($this->adult, $chore))->toBeFalse()
        ->and($this->policy->uncomplete($this->assignee, $chore))->toBeFalse();
});
