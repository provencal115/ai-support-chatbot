<?php

declare(strict_types=1);

return [
    'name' => 'AI Support Assistant',
    'env' => (string) env('APP_ENV', 'local'),
    'url' => rtrim((string) env('APP_URL', ''), '/'),
    'debug' => env('APP_ENV', 'local') === 'local',
    'chat_limit' => 20,
    'chat_window' => 600,
    'login_limit' => 5,
    'login_window' => 900,
];
