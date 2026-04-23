<?php

use App\Http\Controllers\Auth\VerifyEmailController;
use App\Models\Device;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::middleware('guest')->group(function () {
    Volt::route('login', 'pages.auth.login')
        ->name('login');

    Route::post('login', function (\Illuminate\Http\Request $request) {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! \Illuminate\Support\Facades\Auth::attempt($credentials, (bool) $request->boolean('remember'))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        // If the current device isn't registered, send the user straight to device registration.
        $cookieName = config('skynet.device.cookie_name');
        $raw = $request->cookie($cookieName);
        $deviceKnown = false;

        if (is_string($raw)) {
            try {
                $payload = json_decode(Crypt::decryptString($raw), true, flags: JSON_THROW_ON_ERROR);
                $id = $payload['device_id'] ?? null;
                if (is_int($id) && Device::whereKey($id)->exists()) {
                    $deviceKnown = true;
                }
            } catch (\Throwable) {
                // fall through
            }
        }

        return $deviceKnown
            ? redirect()->intended('/')
            : redirect('/register-device');
    });

    Volt::route('forgot-password', 'pages.auth.forgot-password')
        ->name('password.request');

    Volt::route('reset-password/{token}', 'pages.auth.reset-password')
        ->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Volt::route('verify-email', 'pages.auth.verify-email')
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Volt::route('confirm-password', 'pages.auth.confirm-password')
        ->name('password.confirm');
});
