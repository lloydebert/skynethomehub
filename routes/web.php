<?php

use App\Livewire\Dashboard\Placeholder as DashboardPlaceholder;
use App\Livewire\Devices\Register as DeviceRegister;
use App\Livewire\Setup\Wizard;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardPlaceholder::class)
    ->middleware(['web', 'skynet.setup', 'skynet.device', 'skynet.acting'])
    ->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::get('/setup', Wizard::class)->middleware(['web', 'skynet.setup'])->name('setup');

Route::get('/register-device', DeviceRegister::class)
    ->middleware(['web', 'skynet.setup'])
    ->name('devices.register');

require __DIR__.'/auth.php';
