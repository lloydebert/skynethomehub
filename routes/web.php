<?php

use App\Livewire\Devices\Register as DeviceRegister;
use App\Livewire\Setup\Wizard;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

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
