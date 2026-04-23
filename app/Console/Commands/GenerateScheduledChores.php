<?php

namespace App\Console\Commands;

use App\Services\ChoreScheduler;
use Illuminate\Console\Command;

class GenerateScheduledChores extends Command
{
    protected $signature = 'chores:generate {--force : Run even if already run today}';
    protected $description = 'Populate the rolling 7-day chores window from active chore_templates';

    public function handle(ChoreScheduler $scheduler): int
    {
        $result = $scheduler->generate();
        $n = $result['created'];
        $this->info("{$n} chore" . ($n === 1 ? '' : 's') . ' generated.');
        return self::SUCCESS;
    }
}
