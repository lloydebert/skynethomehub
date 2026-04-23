<?php

use App\Livewire\Calendar\Index as CalendarIndex;
use App\Livewire\Chores\Index as ChoresIndex;
use App\Livewire\Chores\Templates as ChoresTemplates;
use App\Livewire\Dashboard\Placeholder as DashboardPlaceholder;
use App\Livewire\Devices\Register as DeviceRegister;
use App\Livewire\Grocery\ListComponent as GroceryList;
use App\Livewire\Rewards\Approvals as RewardsApprovals;
use App\Livewire\Rewards\Catalog as RewardsCatalog;
use App\Livewire\Rewards\Fulfillment as RewardsFulfillment;
use App\Livewire\Setup\Wizard;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'skynet.setup', 'skynet.device', 'skynet.acting'])->group(function () {
    Route::get('/',                 DashboardPlaceholder::class)->name('home');
    Route::get('/grocery',          GroceryList::class)         ->name('grocery.index');
    Route::get('/calendar',         CalendarIndex::class)       ->name('calendar.index');
    Route::get('/chores',            ChoresIndex::class)     ->name('chores.index');
    Route::get('/chores/templates',  ChoresTemplates::class) ->name('chores.templates');
    Route::get('/rewards',           RewardsCatalog::class)  ->name('rewards.index');
    Route::get('/rewards/approvals',   RewardsApprovals::class)  ->name('rewards.approvals');
    Route::get('/rewards/fulfillment', RewardsFulfillment::class)->name('rewards.fulfillment');
});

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
