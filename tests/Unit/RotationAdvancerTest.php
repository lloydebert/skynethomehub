<?php

use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;
use App\Services\RotationAdvancer;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->advancer = new RotationAdvancer();
    $this->a = User::factory()->kid()->create(['name' => 'Alex']);
    $this->b = User::factory()->kid()->create(['name' => 'Bea']);
    $this->c = User::factory()->kid()->create(['name' => 'Cam']);
    $this->template = ChoreTemplate::factory()->rotation([$this->a->id, $this->b->id, $this->c->id])->create();
});

it('returns rotation[0] for the first generation', function () {
    $user = $this->advancer->next($this->template, CarbonImmutable::today());
    expect($user->id)->toBe($this->a->id);
});

it('advances to the next user based on the most recent chore', function () {
    Chore::factory()->for($this->template, 'template')->for($this->a, 'assignee')->create(['due_at' => now()->subDay()]);
    $user = $this->advancer->next($this->template, CarbonImmutable::today());
    expect($user->id)->toBe($this->b->id);
});

it('wraps at the end of the rotation', function () {
    Chore::factory()->for($this->template, 'template')->for($this->c, 'assignee')->create(['due_at' => now()->subDay()]);
    $user = $this->advancer->next($this->template, CarbonImmutable::today());
    expect($user->id)->toBe($this->a->id);
});

it('returns rotation[0] when the last assignee is no longer in the rotation', function () {
    $orphan = User::factory()->kid()->create();
    Chore::factory()->for($this->template, 'template')->for($orphan, 'assignee')->create(['due_at' => now()->subDay()]);
    $user = $this->advancer->next($this->template, CarbonImmutable::today());
    expect($user->id)->toBe($this->a->id);
});

it('walks past deleted users in the rotation', function () {
    $this->b->delete();
    Chore::factory()->for($this->template, 'template')->for($this->a, 'assignee')->create(['due_at' => now()->subDay()]);
    // Next would be Bea (index 1), but she's deleted — walk to Cam.
    $user = $this->advancer->next($this->template, CarbonImmutable::today());
    expect($user?->id)->toBe($this->c->id);
});

it('returns null when the entire rotation is empty', function () {
    $template = ChoreTemplate::factory()->rotation([])->create();
    expect($this->advancer->next($template, CarbonImmutable::today()))->toBeNull();
});
