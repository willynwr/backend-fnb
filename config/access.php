<?php

return [
    // Login Owner tanpa Google, hanya untuk lokal dan tes. Di production selalu ditolak.
    'dev_login' => (bool) env('ACCESS_DEV_LOGIN', false),

    'owner_token_days' => (int) env('ACCESS_OWNER_TOKEN_DAYS', 30),
    'elevated_token_minutes' => 10,
    'employee_token_hours' => (int) env('ACCESS_EMPLOYEE_TOKEN_HOURS', 12),

    // ID token Google yang dipakai untuk elevate harus dibuat dalam batas ini.
    'fresh_id_token_seconds' => 300,

    'offline_pin_iterations' => (int) env('ACCESS_OFFLINE_PIN_ITERATIONS', 120000),
];
