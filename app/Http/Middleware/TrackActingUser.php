<?php

namespace App\Http\Middleware;

use App\Enums\DeviceKind;
use App\Models\Device;
use App\Services\KioskSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackActingUser
{
    public function __construct(private KioskSession $kiosk) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Device|null $device */
        $device = $request->attributes->get('skynet_device');

        $acting = match (true) {
            $device?->kind === DeviceKind::Kiosk => $this->kiosk->actingUser(),
            default => Auth::user(),
        };

        $request->attributes->set('acting_user', $acting);

        if ($acting !== null && $device?->kind === DeviceKind::Kiosk) {
            $this->kiosk->touch();
        }

        return $next($request);
    }
}
