<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Gate::policy(\App\Models\GroceryItem::class, \App\Policies\GroceryItemPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\App\Models\Event::class, \App\Policies\EventPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\App\Models\Chore::class, \App\Policies\ChorePolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\App\Models\ChoreTemplate::class, \App\Policies\ChoreTemplatePolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\App\Models\Reward::class, \App\Policies\RewardPolicy::class);

        \Illuminate\Support\Facades\Gate::define('adjust-points', function (\App\Models\User $actor, \App\Models\User $target) {
            return (new \App\Policies\LedgerPolicy())->adjust($actor, $target);
        });
    }
}
