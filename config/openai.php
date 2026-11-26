<?php

declare(strict_types=1);

return [
    'api_key' => trim((string) env('OPENAI_API_KEY', '')),
    'model' => trim((string) env('OPENAI_MODEL', 'gpt-4o-mini')),
    'timeout' => 25,
    'connect_timeout' => 8,
    'endpoint' => 'https://api.openai.com/v1/responses',
];
