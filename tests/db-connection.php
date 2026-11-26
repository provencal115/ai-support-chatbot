<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;
use App\Core\DatabaseException;

echo 'pdo_pgsql ' . (extension_loaded('pdo_pgsql') ? 'loaded' : 'missing') . PHP_EOL;
echo 'DB_CONNECTION=' . (string) env('DB_CONNECTION', '') . PHP_EOL;
echo 'DB_SSLMODE=' . (string) env('DB_SSLMODE', '') . PHP_EOL;
echo 'DB_HOST ' . (trim((string) env('DB_HOST', '')) === '' ? 'is empty' : 'is set') . PHP_EOL;
echo 'DB_USERNAME ' . (trim((string) env('DB_USERNAME', '')) === '' ? 'is empty' : 'is set') . PHP_EOL;
echo 'DB_PASSWORD ' . (trim((string) env('DB_PASSWORD', '')) === '' ? 'is empty' : 'is set') . PHP_EOL;

try {
    Database::connection();
    $server = Database::one(
        'SELECT current_database() AS database_name, current_setting(\'server_version\') AS server_version'
    );
    $ssl = Database::one(
        'SELECT ssl, version, cipher FROM pg_stat_ssl WHERE pid = pg_backend_pid()'
    );
} catch (DatabaseException $exception) {
    echo $exception->getMessage() . PHP_EOL;
    exit(1);
} catch (Throwable $exception) {
    echo redact($exception->getMessage()) . PHP_EOL;
    exit(1);
}

$configured = strtolower((string) config('database.sslmode'));
if (!in_array($configured, ['require', 'verify-ca', 'verify-full'], true)) {
    $configured = 'require';
}
$backendSsl = is_array($ssl) && (
    $ssl['ssl'] === true
    || $ssl['ssl'] === 1
    || $ssl['ssl'] === '1'
    || $ssl['ssl'] === 't'
    || $ssl['ssl'] === 'true'
);

echo 'Connected to database ' . (string) ($server['database_name'] ?? '') . PHP_EOL;
echo 'PostgreSQL ' . (string) ($server['server_version'] ?? '') . PHP_EOL;
echo 'pg_stat_ssl.ssl=' . json_encode($ssl['ssl'] ?? null) . PHP_EOL;
echo 'pg_stat_ssl.version=' . json_encode($ssl['version'] ?? null) . PHP_EOL;
echo 'pg_stat_ssl.cipher=' . json_encode($ssl['cipher'] ?? null) . PHP_EOL;
echo 'PDO sslmode=' . $configured . PHP_EOL;
echo 'PHP client encryption: ' . ($configured === 'disable' ? 'no' : 'required') . PHP_EOL;
echo 'Database session reports SSL: ' . ($backendSsl ? 'yes' : 'no') . PHP_EOL;
exit(0);
