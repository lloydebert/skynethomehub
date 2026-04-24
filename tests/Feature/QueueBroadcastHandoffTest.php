<?php

use App\Events\ChoreCompleted;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    config()->set('queue.default', 'database');
    config()->set('broadcasting.default', 'null');
    DB::table('jobs')->delete();
});

it('dispatches a ShouldBroadcast event as a database job and drains with queue:work --once', function () {
    ChoreCompleted::dispatch(1, 2, 3);

    expect(DB::table('jobs')->count())->toBe(1);

    Artisan::call('queue:work', [
        '--once' => true,
        '--queue' => 'default',
        '--tries' => 1,
    ]);

    expect(DB::table('jobs')->count())->toBe(0);
    expect(DB::table('failed_jobs')->count())->toBe(0);
});
