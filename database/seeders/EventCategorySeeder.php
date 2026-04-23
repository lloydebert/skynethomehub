<?php

namespace Database\Seeders;

use App\Models\EventCategory;
use Illuminate\Database\Seeder;

class EventCategorySeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['name' => 'School',   'color' => '#4aa3ff', 'icon' => 'academic-cap'],
            ['name' => 'Sports',   'color' => '#7dd87d', 'icon' => 'trophy'],
            ['name' => 'Work',     'color' => '#ff9f4a', 'icon' => 'briefcase'],
            ['name' => 'Family',   'color' => '#9f7bff', 'icon' => 'home'],
            ['name' => 'Personal', 'color' => '#ffd24a', 'icon' => 'user'],
        ];

        foreach ($defaults as $cat) {
            EventCategory::updateOrCreate(['name' => $cat['name']], $cat);
        }
    }
}
