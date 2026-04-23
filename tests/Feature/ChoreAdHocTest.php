<?php

use App\Events\ChoreAdded;
use App\Livewire\Chores\AdHocForm;
use App\Models\Chore;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
    Auth::login($this->adult);
});

it('creates an ad-hoc chore with chore_template_id = null and dispatches ChoreAdded(source=ad_hoc)', function () {
    Event::fake([ChoreAdded::class]);

    Livewire::test(AdHocForm::class)
        ->set('title', 'Move the couch')
        ->set('points', 15)
        ->set('assigneeId', $this->kid->id)
        ->set('dueDate', now()->addDay()->toDateString())
        ->set('dueTime', '18:00')
        ->call('save')
        ->assertHasNoErrors();

    $chore = Chore::latest('id')->first();
    expect($chore->chore_template_id)->toBeNull()
        ->and($chore->title)->toBe('Move the couch')
        ->and($chore->points)->toBe(15)
        ->and($chore->assigned_user_id)->toBe($this->kid->id);

    Event::assertDispatched(ChoreAdded::class, fn ($e) => $e->source === 'ad_hoc' && $e->choreId === $chore->id);
});

it('refuses creation by a kid', function () {
    Auth::logout();
    app('request')->attributes->set('acting_user', $this->kid);

    Livewire::test(AdHocForm::class)
        ->set('title', 'Sneaky')
        ->set('points', 99)
        ->set('assigneeId', $this->kid->id)
        ->set('dueDate', now()->toDateString())
        ->call('save')
        ->assertForbidden();
});
