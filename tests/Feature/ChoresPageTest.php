<?php

use App\Events\ChoreCompleted;
use App\Livewire\Chores\Index;
use App\Models\Chore;
use App\Models\Device;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal($adult)->create();
    $this->withCookie(config('skynet.device.cookie_name'),
        Crypt::encryptString(json_encode(['device_id' => $device->id])));
    Auth::login($adult);
    $this->adult = $adult;
});

it('renders /chores with overdue chores first', function () {
    $kid = User::factory()->kid()->create();
    Chore::factory()->for($kid, 'assignee')->create(['title' => 'Today', 'due_at' => now()->endOfDay()]);
    Chore::factory()->for($kid, 'assignee')->overdue()->create(['title' => 'Overdue!']);

    $response = $this->get('/chores');
    $response->assertOk()->assertSeeLivewire(Index::class);

    // Overdue section appears before today section.
    $body = $response->getContent();
    expect(strpos($body, 'Overdue!'))->toBeLessThan(strpos($body, 'Today'));
});

it('complete button credits assignee and dispatches ChoreCompleted', function () {
    $kid = User::factory()->kid()->create();
    $chore = Chore::factory()->for($kid, 'assignee')->create(['points' => 6]);
    Event::fake([ChoreCompleted::class]);

    Livewire::test(Index::class)
        ->call('complete', $chore->id)
        ->assertHasNoErrors();

    expect($chore->fresh()->completed_at)->not->toBeNull();
    expect(PointsLedgerEntry::where('user_id', $kid->id)->sum('delta'))->toBe(6);
    Event::assertDispatched(ChoreCompleted::class);
});
