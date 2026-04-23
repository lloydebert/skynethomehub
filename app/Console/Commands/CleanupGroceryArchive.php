<?php

namespace App\Console\Commands;

use App\Services\GroceryCleanup;
use Illuminate\Console\Command;

class CleanupGroceryArchive extends Command
{
    protected $signature = 'grocery:cleanup';
    protected $description = 'Hard-delete completed grocery items older than the archive window';

    public function handle(GroceryCleanup $cleanup): int
    {
        $deleted = $cleanup->run();
        $this->info("{$deleted} item" . ($deleted === 1 ? '' : 's') . ' deleted.');
        return self::SUCCESS;
    }
}
