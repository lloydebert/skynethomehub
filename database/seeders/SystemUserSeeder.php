<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class SystemUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['role' => UserRole::System->value, 'name' => 'Unassigned'],
            [
                'avatar_color' => '#888888',
                'avatar_emoji' => '👻',
            ],
        );
    }
}
