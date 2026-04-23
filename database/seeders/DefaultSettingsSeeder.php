<?php

namespace Database\Seeders;

use App\Services\SettingsService;
use Illuminate\Database\Seeder;

class DefaultSettingsSeeder extends Seeder
{
    public function run(SettingsService $settings): void
    {
        $defaults = [
            'grocery.kids_can_add'                     => true,
            'calendar.kids_can_create_events'          => false,
            'chores.kids_can_request_rewards'          => true,
            'dashboard.show_overdue_publicly'          => true,
            'kiosk.acting_user_idle_timeout_seconds'   => 300,
            'kiosk.require_pin_for_sensitive_actions'  => true,
            'timezone'                                 => 'UTC',
        ];

        foreach ($defaults as $key => $value) {
            if ($settings->get($key, '__missing__') === '__missing__') {
                $settings->set($key, $value);
            }
        }
    }
}
