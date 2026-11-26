<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Customer
{
    public static function findById(int $id): ?array
    {
        return Database::one('SELECT * FROM customers WHERE id = ? LIMIT 1', [$id]);
    }

    public static function findByToken(string $token): ?array
    {
        return Database::one('SELECT * FROM customers WHERE session_token = ? LIMIT 1', [$token]);
    }

    public static function create(string $token): array
    {
        $id = Database::insert(
            'INSERT INTO customers (session_token) VALUES (?)',
            [$token]
        );

        return self::findById($id) ?? ['id' => $id, 'session_token' => $token];
    }

    public static function countAll(): int
    {
        $row = Database::one('SELECT COUNT(*) AS total FROM customers');

        return (int) ($row['total'] ?? 0);
    }

    public static function recentWithConversations(int $limit = 5): array
    {
        return Database::select(
            'SELECT c.id, c.name, c.email, c.created_at, COUNT(cv.id) AS conversations
             FROM customers c
             LEFT JOIN conversations cv ON cv.customer_id = c.id
             GROUP BY c.id
             ORDER BY c.created_at DESC
             LIMIT ?',
            [$limit]
        );
    }

    public static function updateContact(int $id, string $name, string $email, string $phone): void
    {
        Database::execute(
            'UPDATE customers SET name = ?, email = ?, phone = ? WHERE id = ?',
            [$name, mb_strtolower($email), $phone, $id]
        );
    }
}
