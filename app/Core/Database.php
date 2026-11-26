<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        if (!extension_loaded('pdo_pgsql')) {
            throw new DatabaseException('The PDO PostgreSQL extension (pdo_pgsql) is not enabled. In C:\\xampp\\php\\php.ini enable extension=pgsql and extension=pdo_pgsql, then restart Apache.');
        }

        $connection = (string) config('database.connection');
        if ($connection !== 'pgsql') {
            throw new DatabaseException('DB_CONNECTION must be pgsql. This application uses Supabase PostgreSQL and does not fall back to MariaDB.');
        }

        $host = (string) config('database.host');
        $port = (int) config('database.port');
        $database = (string) config('database.database');
        $username = (string) config('database.username');
        $password = (string) config('database.password');
        $sslmode = strtolower((string) config('database.sslmode'));

        if ($host === '' || $username === '' || $password === '') {
            throw new DatabaseException('Database credentials are incomplete. Set DB_HOST, DB_USERNAME, and DB_PASSWORD from the Supabase session pooler.');
        }
        if (!preg_match('/^[A-Za-z0-9._:-]+$/', $host)) {
            throw new DatabaseException('Database host is not valid.');
        }
        if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
            throw new DatabaseException('Database name is not valid.');
        }
        if ($port < 1 || $port > 65535) {
            throw new DatabaseException('Database port is not valid.');
        }
        if ($port === 6543) {
            throw new DatabaseException('Port 6543 is the Supabase transaction pooler. Use the session pooler on port 5432.');
        }
        if (!in_array($sslmode, ['require', 'verify-ca', 'verify-full'], true)) {
            $sslmode = 'require';
        }
        putenv('PGSSLMODE=' . $sslmode);

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
            $host,
            $port,
            $database,
            $sslmode
        );

        try {
            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET TIME ZONE 'UTC'");
        } catch (PDOException $exception) {
            app_log('error', 'Database connection failed', [
                'code' => (string) $exception->getCode(),
                'detail' => $exception->getMessage(),
            ]);
            throw new DatabaseException('Database connection failed. Check the Supabase session pooler host, user, password, and that DB_SSLMODE=require.');
        }

        self::$pdo = $pdo;

        return self::$pdo;
    }

    public static function select(string $sql, array $params = []): array
    {
        $rows = self::run($sql, $params)->fetchAll();

        return array_map([self::class, 'normalise'], $rows);
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();

        return $row === false ? null : self::normalise($row);
    }

    public static function execute(string $sql, array $params = []): int
    {
        return self::run($sql, $params)->rowCount();
    }

    public static function insert(string $sql, array $params = []): int
    {
        if (!preg_match('/\bRETURNING\b/i', $sql)) {
            $sql .= ' RETURNING id';
        }

        $row = self::run($sql, $params)->fetch();
        $id = (int) ($row['id'] ?? 0);
        if ($id < 1) {
            throw new DatabaseException('The database did not return a new row id.');
        }

        return $id;
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();

            return $result;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private static function run(string $sql, array $params): PDOStatement
    {
        $statement = self::connection()->prepare($sql);
        foreach (array_values($params) as $index => $value) {
            $statement->bindValue($index + 1, $value, self::type($value));
        }
        $statement->execute();

        return $statement;
    }

    private static function type(mixed $value): int
    {
        return match (true) {
            $value === null => PDO::PARAM_NULL,
            is_int($value) => PDO::PARAM_INT,
            is_bool($value) => PDO::PARAM_BOOL,
            default => PDO::PARAM_STR,
        };
    }

    private static function normalise(array $row): array
    {
        foreach (['is_active', 'is_unanswered', 'suggest_human'] as $flag) {
            if (array_key_exists($flag, $row)) {
                $row[$flag] = self::flag($row[$flag]);
            }
        }

        return $row;
    }

    private static function flag(mixed $value): int
    {
        return (is_bool($value) && $value) || $value === 1 || $value === '1' || $value === 't' || $value === 'true' ? 1 : 0;
    }
}
