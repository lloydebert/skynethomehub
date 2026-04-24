<?php

use App\Livewire\Widgets\GroceryPeek;
use App\Models\GroceryItem;
use App\Models\User;
use Livewire\Livewire;

it('renders open grocery items newest first, limited to $limit', function () {
    $user = User::factory()->create();
    foreach (range(1, 12) as $n) {
        $item = new GroceryItem(['name' => "item {$n}", 'added_by_user_id' => $user->id]);
        $item->created_at = now()->subMinutes(13 - $n);
        $item->save();
    }

    $rendered = Livewire::test(GroceryPeek::class, ['limit' => 8])->html();

    foreach (['item 12', 'item 11', 'item 10', 'item 9', 'item 8', 'item 7', 'item 6', 'item 5'] as $name) {
        expect($rendered)->toContain($name);
    }
    expect($rendered)->not->toContain('item 4');

    $positions = collect(['item 12', 'item 11', 'item 10', 'item 9'])
        ->map(fn ($n) => strpos($rendered, $n));
    expect($positions->toArray())->toEqual($positions->sort()->values()->toArray());
});

it('shows empty-state when no open items', function () {
    Livewire::test(GroceryPeek::class)
        ->assertSeeText('Grocery list is clear.');
});

it('skips completed items', function () {
    $user = User::factory()->create();
    GroceryItem::create(['name' => 'milk', 'added_by_user_id' => $user->id]);
    GroceryItem::create(['name' => 'bread', 'added_by_user_id' => $user->id, 'completed_at' => now()]);

    Livewire::test(GroceryPeek::class)
        ->assertSeeText('milk')
        ->assertDontSeeText('bread');
});

it('declares echo listeners for the three grocery events', function () {
    $reflection = new ReflectionClass(GroceryPeek::class);
    $method = $reflection->getMethod('onGroceryChanged');
    $attributes = collect($method->getAttributes(\Livewire\Attributes\On::class))
        ->map(fn ($a) => $a->newInstance()->event)
        ->values()
        ->all();

    expect($attributes)->toEqualCanonicalizing([
        'echo:household,GroceryItemAdded',
        'echo:household,GroceryItemCompleted',
        'echo:household,GroceryItemReopened',
    ]);
});
