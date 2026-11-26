<?php

declare(strict_types=1);

return [
    'connection' => (string) env('DB_CONNECTION', 'pgsql'),
    'host' => (string) env('DB_HOST', ''),
    'port' => (int) env('DB_PORT', 5432),
    'database' => (string) env('DB_DATABASE', 'postgres'),
    'username' => (string) env('DB_USERNAME', ''),
    'password' => (string) env('DB_PASSWORD', ''),
    'sslmode' => (string) env('DB_SSLMODE', 'require'),
];
