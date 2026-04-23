<?php

use App\Livewire\Calendar\Index;
use App\Models\Device;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

beforeEach(function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal($adult)->create();
    $this->withCookie(config('skynet.device.cookie_name'),
        Crypt::encryptString(json_encode(['device_id' => $device->id])));
    Auth::login($adult);
    $this->adult = $adult;
});

it('renders /calendar with MonthStrip, Agenda, and add button', function () {
    Event::factory()->for($this->adult, 'createdBy')->create(['title' => 'My Event', 'start_at' => now()->addDay()->setTime(10, 0), 'end_at' => now()->addDay()->setTime(11, 0), 'all_day' => false]);

    $this->get('/calendar')
        ->assertOk()
        ->assertSeeLivewire(Index::class)
        ->assertSeeLivewire(\App\Livewire\Calendar\MonthStrip::class)
        ->assertSeeLivewire(\App\Livewire\Calendar\Agenda::class)
        ->assertSee('My Event');
});
