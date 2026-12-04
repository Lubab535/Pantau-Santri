<?php

return [
    'admin' => [
        'initial_email' => env('ADMIN_INITIAL_EMAIL', 'admin@pantausantri.local'),
        'initial_password' => env('ADMIN_INITIAL_PASSWORD'),
    ],
    'performance_thresholds' => [
        'sangat_baik' => 85,
        'baik' => 75,
        'cukup' => 60,
    ],
    'payment_reminder_days' => env('PANTAU_PAYMENT_REMINDER_DAYS', 3),
];
