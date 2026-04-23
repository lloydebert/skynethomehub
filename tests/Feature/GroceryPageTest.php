<?php

use App\Models\Device;
use App\Models\GroceryItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

beforeEach(function () {
    // Minimum setup so skynet.setup + skynet.device middleware pass.
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal($adult)->create();
    $this->withCookie(config('skynet.device.cookie_name'),
        \Illuminate\Support\Facades\Crypt::encryptString(json_encode(['device_id' => $device->id])));
    Auth::login($adult);
    $this->adult = $adult;
});

it('renders /grocery with current open items', function () {
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Milk']);
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Eggs']);

    $this->get('/grocery')
        ->assertOk()
        ->assertSeeLivewire(\App\Livewire\Grocery\ListComponent::class)
        ->assertSee('Milk')
        ->assertSee('Eggs');
});
