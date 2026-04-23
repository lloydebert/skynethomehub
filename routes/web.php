<?php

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

require __DIR__.'/auth.php';
