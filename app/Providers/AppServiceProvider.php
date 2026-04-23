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
        \Illuminate\Support\Facades\Gate::policy(\App\Models\RewardRedemption::class, \App\Policies\RedemptionPolicy::class);

        \Illuminate\Support\Facades\Gate::define('adjust-points', function (\App\Models\User $actor, \App\Models\User $target) {
            return (new \App\Policies\LedgerPolicy())->adjust($actor, $target);
        });

        \Illuminate\Support\Facades\Gate::define('request-reward', function (\App\Models\User $actor, \App\Models\Reward $reward, \App\Models\User $target) {
            return (new \App\Policies\RedemptionPolicy(app(\App\Services\SettingsService::class)))->request($actor, $reward, $target);
        });
    }
}
