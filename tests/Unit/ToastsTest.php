<?php

use App\Livewire\Toasts;
use Livewire\Livewire;

it('pushes a toast and assigns a unique id', function () {
    $component = Livewire::test(Toasts::class)
        ->call('push', 'success', 'Saved!')
        ->assertSet('toasts', function (array $toasts) {
            expect($toasts)->toHaveCount(1);
            expect($toasts[0]['type'])->toBe('success');
            expect($toasts[0]['message'])->toBe('Saved!');
            expect($toasts[0]['id'])->toBeString()->not->toBeEmpty();
            return true;
        });
});

it('coerces an invalid type to info', function () {
    Livewire::test(Toasts::class)
        ->call('push', 'explosion', 'Uh oh')
        ->assertSet('toasts.0.type', 'info');
});

it('drops the oldest toast when pushing a sixth', function () {
    $c = Livewire::test(Toasts::class);
    for ($i = 1; $i <= 6; $i++) {
        $c->call('push', 'info', "message {$i}");
    }
    $c->assertSet('toasts', function (array $toasts) {
        expect($toasts)->toHaveCount(5);
        expect($toasts[0]['message'])->toBe('message 2');
        expect($toasts[4]['message'])->toBe('message 6');
        return true;
    });
});

it('dismisses a toast by id', function () {
    $c = Livewire::test(Toasts::class)
        ->call('push', 'info', 'one')
        ->call('push', 'info', 'two');

    $firstId = $c->get('toasts.0.id');
    $c->call('dismiss', $firstId)
        ->assertSet('toasts', function (array $toasts) {
            expect($toasts)->toHaveCount(1);
            expect($toasts[0]['message'])->toBe('two');
            return true;
        });
});

it('listens for the toast event', function () {
    Livewire::test(Toasts::class)
        ->dispatch('toast', type: 'error', message: 'Boom')
        ->assertSet('toasts.0.type', 'error')
        ->assertSet('toasts.0.message', 'Boom');
});
