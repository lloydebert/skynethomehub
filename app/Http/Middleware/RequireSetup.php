<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSetup
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->setupComplete()) {
            return $next($request);
        }

        if ($request->is('setup') || $request->is('setup/*')) {
            return $next($request);
        }

        return redirect('/setup');
    }

    private function setupComplete(): bool
    {
        return User::whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])->exists();
    }
}
