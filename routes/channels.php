<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| `household` is a public channel consumed by every kiosk and personal
| device. No auth callback is needed — Laravel treats un-registered channel
| names as public.
|
| Plan 1C₂ adds private-channel auth here for per-user and per-device
| subscriptions:
|   Broadcast::channel('user.{id}', fn ($user, $id) => (int)$user->id === (int)$id);
|   Broadcast::channel('device.{id}', fn ($user, $id) => ... adult + device ownership ...);
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
