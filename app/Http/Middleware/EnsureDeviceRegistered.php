<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceRegistered
{
    public function handle(Request $request, Closure $next): Response
    {
        $cookieName = config('skynet.device.cookie_name');
        $raw = $request->cookie($cookieName);

        $device = $this->resolveDevice($raw);

        if ($device === null) {
            return redirect('/register-device');
        }

        $device->forceFill(['last_seen_at' => now()])->saveQuietly();
        $request->attributes->set('skynet_device', $device);

        return $next($request);
    }

    private function resolveDevice(?string $raw): ?Device
    {
        if ($raw === null) {
            return null;
        }

        try {
            $payload = json_decode(Crypt::decryptString($raw), true, flags: JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        $id = $payload['device_id'] ?? null;
        if (! is_int($id)) {
            return null;
        }

        return Device::find($id);
    }
}
