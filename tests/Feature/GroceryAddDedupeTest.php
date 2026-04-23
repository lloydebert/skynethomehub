<?php

use App\Events\GroceryItemAdded;
use App\Livewire\Grocery\QuickAdd;
use App\Models\GroceryItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    Auth::login($this->adult);
});

it('adds a new item and dispatches GroceryItemAdded', function () {
    Event::fake([GroceryItemAdded::class]);

    Livewire::test(QuickAdd::class)
        ->set('input', 'Milk')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('input', '')
        ->assertSet('dupMessage', '');

    expect(GroceryItem::where('name', 'Milk')->count())->toBe(1);

    Event::assertDispatched(GroceryItemAdded::class, function ($event) {
        return $event->name === 'Milk' && $event->addedByUserId === $this->adult->id;
    });
});

it('silently dedupes against open items with same name (case-insensitive, trimmed)', function () {
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Milk']);
    Event::fake([GroceryItemAdded::class]);

    Livewire::test(QuickAdd::class)
        ->set('input', '  milk  ')
        ->call('submit')
        ->assertSet('input', '')
        ->assertSet('dupMessage', 'Already on the list.');

    expect(GroceryItem::where('name', 'like', 'milk')->count())->toBe(1);
    Event::assertNotDispatched(GroceryItemAdded::class);
});

it('allows re-adding a completed item', function () {
    GroceryItem::factory()->for($this->adult, 'addedBy')->completed($this->adult)->create(['name' => 'Milk']);
    Event::fake([GroceryItemAdded::class]);

    Livewire::test(QuickAdd::class)
        ->set('input', 'Milk')
        ->call('submit')
        ->assertSet('input', '')
        ->assertSet('dupMessage', '');

    expect(GroceryItem::whereNull('completed_at')->where('name', 'Milk')->count())->toBe(1);
    Event::assertDispatched(GroceryItemAdded::class);
});

it('blocks kid adds when settings.grocery.kids_can_add = false', function () {
    app(\App\Services\SettingsService::class)->set('grocery.kids_can_add', false);

    $kid = User::factory()->kid()->create();
    Auth::logout();

    // Manually set the acting_user attribute that TrackActingUser middleware normally sets.
    app('request')->attributes->set('acting_user', $kid);

    Livewire::test(QuickAdd::class)
        ->set('input', 'Candy')
        ->call('submit')
        ->assertForbidden();
});
