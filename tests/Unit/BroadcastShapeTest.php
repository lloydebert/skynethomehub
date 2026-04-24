<?php

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

$eventClasses = [
    \App\Events\ChoreAdded::class,
    \App\Events\ChoreCompleted::class,
    \App\Events\ChoreUncompleted::class,
    \App\Events\RewardRequested::class,
    \App\Events\RewardDecided::class,
    \App\Events\RewardFulfilled::class,
    \App\Events\PointsAdjusted::class,
    \App\Events\EventCreated::class,
    \App\Events\EventUpdated::class,
    \App\Events\EventDeleted::class,
    \App\Events\GroceryItemAdded::class,
    \App\Events\GroceryItemCompleted::class,
    \App\Events\GroceryItemReopened::class,
];

dataset('event classes', array_map(fn ($c) => [$c], $eventClasses));

it('implements ShouldBroadcast', function (string $class) {
    expect(is_subclass_of($class, ShouldBroadcast::class))->toBeTrue();
})->with('event classes');

it('broadcasts on the household channel', function (string $class) {
    $instance = buildEventInstance($class);
    $channels = $instance->broadcastOn();
    expect($channels)->toBeArray()->toHaveCount(1);
    expect($channels[0])->toBeInstanceOf(Channel::class);
    expect($channels[0]->name)->toBe('household');
})->with('event classes');

it('broadcastAs returns the class basename', function (string $class) {
    $instance = buildEventInstance($class);
    expect($instance->broadcastAs())->toBe(class_basename($class));
})->with('event classes');

it('broadcastWith keys match constructor promoted-property names', function (string $class) {
    $instance = buildEventInstance($class);
    $payload = $instance->broadcastWith();

    $reflection = new ReflectionClass($class);
    $ctor = $reflection->getConstructor();
    expect($ctor)->not->toBeNull();

    $propertyNames = collect($ctor->getParameters())
        ->map(fn (ReflectionParameter $p) => $p->getName())
        ->all();

    expect(array_keys($payload))->toEqualCanonicalizing($propertyNames);

    foreach ($propertyNames as $name) {
        $prop = $instance->{$name};
        if ($prop instanceof \Carbon\CarbonInterface) {
            expect($payload[$name])->toBe($prop->toIso8601String());
        } else {
            expect($payload[$name])->toBe($prop);
        }
    }
})->with('event classes');

function buildEventInstance(string $class): object
{
    $reflection = new ReflectionClass($class);
    $ctor = $reflection->getConstructor();
    $args = array_map(function (ReflectionParameter $p) {
        $type = (string) $p->getType();
        return match (true) {
            $type === 'int' => 1,
            $type === 'string' => 'x',
            str_contains($type, 'CarbonInterface'), str_contains($type, 'Carbon\\Carbon') => \Carbon\CarbonImmutable::parse('2026-04-24T00:00:00Z'),
            $p->allowsNull() => null,
            default => 1,
        };
    }, $ctor->getParameters());
    return $reflection->newInstanceArgs($args);
}
