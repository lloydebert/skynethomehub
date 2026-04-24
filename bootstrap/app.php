<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'skynet.device' => \App\Http\Middleware\EnsureDeviceRegistered::class,
            'skynet.setup'  => \App\Http\Middleware\RequireSetup::class,
            'skynet.acting' => \App\Http\Middleware\TrackActingUser::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('grocery:cleanup')->dailyAt('03:00');
        $schedule->command('chores:generate')
            ->dailyAt('00:05')
            ->timezone(config('app.timezone'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
