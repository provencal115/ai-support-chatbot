<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/bootstrap.php';

use App\Core\Database;
use App\Core\DatabaseException;

$apply = in_array('--apply', $argv ?? [], true);
$checkSql = in_array('--check-sql', $argv ?? [], true);
$tables = [
    'admins',
    'customers',
    'conversations',
    'messages',
    'knowledge_categories',
    'knowledge_articles',
    'support_enquiries',
    'application_settings',
    'activity_logs',
    'rate_limits',
    'message_feedback',
    'enquiry_notifications',
];

if ($checkSql) {
    foreach (['schema.sql', 'seed.sql'] as $name) {
        $sql = file_get_contents(__DIR__ . '/' . $name);
        if ($sql === false) {
            echo "Could not read {$name}\n";
            exit(1);
        }
        $statements = splitSql($sql);
        foreach ($statements as $statement) {
            if (preg_match('/\b(DROP\s+(TABLE|DATABASE|SCHEMA)|TRUNCATE|DELETE\s+FROM)\b/i', $statement)) {
                echo "{$name} contains a destructive statement.\n";
                exit(1);
            }
        }
        echo $name . ' statements: ' . count($statements) . PHP_EOL;
    }
    echo "SQL files parsed. Nothing was sent to a database.\n";
    exit(0);
}

echo "Supabase PostgreSQL install\n";
echo 'DB_CONNECTION=' . (string) env('DB_CONNECTION', '') . PHP_EOL;
echo 'DB_PORT=' . (string) env('DB_PORT', '') . PHP_EOL;
echo 'DB_DATABASE=' . (string) env('DB_DATABASE', '') . PHP_EOL;
echo 'DB_SSLMODE=' . (string) env('DB_SSLMODE', '') . PHP_EOL;
echo 'DB_HOST ' . (trim((string) env('DB_HOST', '')) === '' ? 'is empty' : 'is set') . PHP_EOL;
echo 'DB_USERNAME ' . (trim((string) env('DB_USERNAME', '')) === '' ? 'is empty' : 'is set') . PHP_EOL;
echo 'DB_PASSWORD ' . (trim((string) env('DB_PASSWORD', '')) === '' ? 'is empty' : 'is set') . PHP_EOL;

try {
    $existingRows = Database::select(
        "SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename"
    );
} catch (DatabaseException $exception) {
    echo $exception->getMessage() . PHP_EOL;
    exit(1);
}

$existing = array_map(static fn (array $row): string => (string) $row['tablename'], $existingRows);
$overlap = array_values(array_intersect($tables, $existing));

echo 'Public tables visible: ' . count($existing) . PHP_EOL;
if ($overlap !== []) {
    echo 'Application tables already present: ' . implode(', ', $overlap) . PHP_EOL;
    echo "No schema or seed SQL was executed.\n";
    exit(0);
}

echo "None of the application tables exist.\n";
echo "schema.sql would create: " . implode(', ', $tables) . PHP_EOL;
echo "It also creates foreign keys, indexes, a GIN full-text index, and updated_at triggers.\n";
echo "seed.sql would insert fictional demo rows only when admins is empty.\n";

if (!$apply) {
    echo "Dry run only. Re-run with --apply to create these missing tables.\n";
    exit(0);
}

$schema = file_get_contents(dirname(__DIR__) . '/postgresql/schema.sql');
$seed = file_get_contents(dirname(__DIR__) . '/postgresql/seed.sql');
if ($schema === false || $seed === false) {
    echo "Could not read the PostgreSQL SQL files.\n";
    exit(1);
}

try {
    runScript($schema);
    runScript($seed);
} catch (Throwable $exception) {
    echo 'Import failed: ' . redact($exception->getMessage()) . PHP_EOL;
    exit(1);
}

echo "Schema and fictional seed data were created.\n";
exit(0);

function runScript(string $sql): void
{
    $pdo = Database::connection();
    $pdo->beginTransaction();
    try {
        foreach (splitSql($sql) as $statement) {
            if (preg_match('/\b(DROP\s+(TABLE|DATABASE|SCHEMA)|TRUNCATE|DELETE\s+FROM)\b/i', $statement)) {
                throw new RuntimeException('Refusing to run a destructive statement.');
            }
            $pdo->exec($statement);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function splitSql(string $sql): array
{
    $lines = preg_split('/\R/', $sql) ?: [];
    $clean = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*--/', $line)) {
            continue;
        }
        $clean[] = $line;
    }

    $source = implode("\n", $clean);
    $statements = [];
    $buffer = '';
    $dollar = false;
    $length = strlen($source);
    for ($i = 0; $i < $length; $i++) {
        if (!$dollar && substr($source, $i, 2) === '$$') {
            $dollar = true;
            $buffer .= '$$';
            $i++;
            continue;
        }
        if ($dollar && substr($source, $i, 2) === '$$') {
            $dollar = false;
            $buffer .= '$$';
            $i++;
            continue;
        }
        $character = $source[$i];
        if (!$dollar && $character === ';') {
            $statement = trim($buffer);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $buffer = '';
            continue;
        }
        $buffer .= $character;
    }

    $statement = trim($buffer);
    if ($statement !== '') {
        $statements[] = $statement;
    }

    return $statements;
}
