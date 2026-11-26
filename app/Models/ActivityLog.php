<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ActivityLog
{
    public static function record(?int $adminId, string $action, string $description, ?string $ip): void
    {
        Database::insert(
            'INSERT INTO activity_logs (admin_id, action, description, ip_address) VALUES (?, ?, ?, ?)',
            [$adminId, mb_substr($action, 0, 80), mb_substr($description, 0, 500), $ip]
        );
    }

    public static function recent(int $limit = 8): array
    {
        return Database::select(
            'SELECT l.*, a.name AS admin_name
             FROM activity_logs l
             LEFT JOIN admins a ON a.id = l.admin_id
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT ?',
            [$limit]
        );
    }
}
