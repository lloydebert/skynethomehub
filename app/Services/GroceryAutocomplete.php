<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GroceryAutocomplete
{
    /**
     * Return up to 20 distinct grocery names grouped case-insensitively,
     * ranked by most recent creation. Optional prefix filter.
     *
     * @return Collection<int, array{name: string, last_used_at: string}>
     */
    public function suggest(string $query = ''): Collection
    {
        $q = trim($query);
        $builder = DB::table('grocery_items')
            ->selectRaw('name, MAX(created_at) AS last_used_at')
            ->groupByRaw('LOWER(name)')
            ->orderByDesc('last_used_at')
            ->limit(20);

        if ($q !== '') {
            // Prefix match, case-insensitive
            $builder->whereRaw('LOWER(name) LIKE ?', [strtolower($q) . '%']);
        }

        return collect($builder->get())->map(fn ($row) => [
            'name' => $row->name,
            'last_used_at' => $row->last_used_at,
        ]);
    }
}
