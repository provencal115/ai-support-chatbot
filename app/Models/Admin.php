<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Admin
{
    public static function findById(int $id): ?array
    {
        return Database::one('SELECT * FROM admins WHERE id = ? LIMIT 1', [$id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM admins WHERE email = ? LIMIT 1', [mb_strtolower($email)]);
    }

    public static function touchLogin(int $id): void
    {
        Database::execute('UPDATE admins SET last_login_at = CURRENT_TIMESTAMP WHERE id = ?', [$id]);
    }

    public static function updatePassword(int $id, string $hash): void
    {
        Database::execute('UPDATE admins SET password_hash = ? WHERE id = ?', [$hash, $id]);
    }

    public static function create(string $name, string $email, string $hash, string $role): int
    {
        return Database::insert(
            'INSERT INTO admins (name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)',
            [$name, mb_strtolower($email), $hash, $role]
        );
    }
}
