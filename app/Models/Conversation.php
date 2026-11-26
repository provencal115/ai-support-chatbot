<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Conversation
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM conversations WHERE id = ? LIMIT 1', [$id]);
    }

    public static function belongsTo(int $id, int $customerId): bool
    {
        $row = Database::one(
            'SELECT id FROM conversations WHERE id = ? AND customer_id = ? LIMIT 1',
            [$id, $customerId]
        );

        return $row !== null;
    }

    public static function openForCustomer(int $customerId): ?array
    {
        return Database::one(
            'SELECT * FROM conversations WHERE customer_id = ? AND status = ? ORDER BY updated_at DESC, id DESC LIMIT 1',
            [$customerId, 'open']
        );
    }

    public static function forCustomer(int $customerId, int $limit = 30): array
    {
        return Database::select(
            'SELECT id, title, status, created_at, updated_at
             FROM conversations
             WHERE customer_id = ?
             ORDER BY updated_at DESC, id DESC
             LIMIT ?',
            [$customerId, $limit]
        );
    }

    public static function create(int $customerId): array
    {
        $id = Database::insert(
            'INSERT INTO conversations (customer_id, status) VALUES (?, ?)',
            [$customerId, 'open']
        );

        return self::find($id) ?? ['id' => $id, 'customer_id' => $customerId, 'title' => null, 'status' => 'open'];
    }

    public static function closeOthers(int $customerId, int $exceptId): void
    {
        Database::execute(
            'UPDATE conversations SET status = ? WHERE customer_id = ? AND id <> ? AND status = ?',
            ['closed', $customerId, $exceptId, 'open']
        );
    }

    public static function markOpen(int $id, int $customerId): void
    {
        Database::execute(
            'UPDATE conversations SET status = ? WHERE id = ? AND customer_id = ?',
            ['open', $id, $customerId]
        );
    }

    public static function setTitleIfEmpty(int $id, string $title): void
    {
        $title = trim(preg_replace('/\s+/', ' ', $title) ?? '');
        if ($title === '') {
            return;
        }

        Database::execute(
            'UPDATE conversations SET title = ? WHERE id = ? AND (title IS NULL OR title = ?)',
            [mb_substr($title, 0, 180), $id, '']
        );
    }

    public static function touch(int $id): void
    {
        Database::execute('UPDATE conversations SET updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$id]);
    }

    public static function countAll(): int
    {
        return (int) (Database::one('SELECT COUNT(*) AS total FROM conversations')['total'] ?? 0);
    }

    public static function countOpen(): int
    {
        return (int) (Database::one("SELECT COUNT(*) AS total FROM conversations WHERE status = 'open'")['total'] ?? 0);
    }

    public static function countsByDay(): array
    {
        return Database::select(
            'SELECT DATE(created_at) AS day, COUNT(*) AS total
             FROM conversations
             WHERE created_at >= (CURRENT_DATE - 13)
             GROUP BY DATE(created_at)
             ORDER BY day ASC'
        );
    }

    public static function adminList(string $search, int $limit, int $offset): array
    {
        $where = '';
        $params = [];
        if ($search !== '') {
            $where = 'WHERE c.title LIKE ? ESCAPE \'\\\\\' OR cu.name LIKE ? ESCAPE \'\\\\\' OR cu.email LIKE ? ESCAPE \'\\\\\'';
            $like = self::like($search);
            $params = [$like, $like, $like];
        }

        $params[] = $limit;
        $params[] = $offset;

        return Database::select(
            "SELECT c.*, cu.name AS customer_name, cu.email AS customer_email,
                    (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id) AS message_count
             FROM conversations c
             INNER JOIN customers cu ON cu.id = c.customer_id
             {$where}
             ORDER BY c.updated_at DESC, c.id DESC
             LIMIT ? OFFSET ?",
            $params
        );
    }

    public static function adminCount(string $search): int
    {
        if ($search === '') {
            return self::countAll();
        }

        $like = self::like($search);
        $row = Database::one(
            'SELECT COUNT(*) AS total
             FROM conversations c
             INNER JOIN customers cu ON cu.id = c.customer_id
             WHERE c.title LIKE ? ESCAPE \'\\\\\' OR cu.name LIKE ? ESCAPE \'\\\\\' OR cu.email LIKE ? ESCAPE \'\\\\\'',
            [$like, $like, $like]
        );

        return (int) ($row['total'] ?? 0);
    }

    public static function adminFind(int $id): ?array
    {
        return Database::one(
            'SELECT c.*, cu.name AS customer_name, cu.email AS customer_email, cu.phone AS customer_phone
             FROM conversations c
             INNER JOIN customers cu ON cu.id = c.customer_id
             WHERE c.id = ?
             LIMIT 1',
            [$id]
        );
    }

    private static function like(string $search): string
    {
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

        return '%' . $escaped . '%';
    }
}
