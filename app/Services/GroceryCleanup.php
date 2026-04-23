<?php

namespace App\Services;

use App\Models\GroceryItem;

class GroceryCleanup
{
    public function run(): int
    {
        $days = (int) config('skynet.grocery.archive_days', 30);

        return GroceryItem::query()
            ->whereNotNull('completed_at')
            ->where('completed_at', '<', now()->subDays($days))
            ->delete();
    }
}
