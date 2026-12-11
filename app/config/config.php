<?php
/**
 * Application configuration.
 * Values can be overridden with environment variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, APP_DEBUG).
 */
return [
    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('DB_PORT') ?: 3307),   // XAMPP MySQL runs on 3307 on this PC (3306 is taken by Windows)
        'name'    => getenv('DB_NAME') ?: 'school_fees_db',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'     => 'FeeTrack',
        'tagline'  => 'Online School Fees Management',
        'currency' => 'RWF',
        'timezone' => 'Africa/Kigali',
        'debug'    => getenv('APP_DEBUG') === '1',
        'session_idle_seconds' => 1800,   // auto-logout after 30 min idle
        'max_login_attempts'   => 5,      // then lock for lockout_seconds
        'lockout_seconds'      => 300,
    ],
];
