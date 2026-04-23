<?php

return [
    'device' => [
        'cookie_name' => 'skynet_device',
        'cookie_days' => 365,
    ],
    'kiosk' => [
        'acting_user_idle_timeout_seconds' => 300,
        'maintenance_mode_idle_minutes' => 10,
        'pin_lockout_threshold' => 5,
        'pin_lockout_minutes' => 5,
        'pin_reverify_seconds' => 30,
    ],
    'grocery' => [
        'archive_days' => 30,
        'visible_done_hours' => 24,
    ],
    'chores' => [
        'generation_window_days' => 7,
    ],
];
