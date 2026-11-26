<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class SupportEnquiry
{
    public const STATUSES = ['new', 'in_progress', 'resolved', 'closed'];

    public static function create(
        ?int $customerId,
        ?int $conversationId,
        string $name,
        string $email,
        string $phone,
        string $enquiry
    ): int {
        return Database::insert(
            'INSERT INTO support_enquiries (customer_id, conversation_id, name, email, phone, enquiry, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$customerId, $conversationId, $name, mb_strtolower($email), $phone, $enquiry, 'new']
        );
    }

    public static function find(int $id): ?array
    {
        return Database::one(
            'SELECT e.*, c.title AS conversation_title,
                    ne.status AS email_status, ne.error_message AS email_error, ne.sent_at AS email_sent_at,
                    nw.status AS whatsapp_status, nw.error_message AS whatsapp_error, nw.sent_at AS whatsapp_sent_at
             FROM support_enquiries e
             LEFT JOIN conversations c ON c.id = e.conversation_id
             LEFT JOIN enquiry_notifications ne ON ne.enquiry_id = e.id AND ne.channel = \'email\'
             LEFT JOIN enquiry_notifications nw ON nw.enquiry_id = e.id AND nw.channel = \'whatsapp\'
             WHERE e.id = ?
             LIMIT 1',
            [$id]
        );
    }

    public static function list(string $status, string $search, int $limit, int $offset): array
    {
        [$where, $params] = self::filters($status, $search);
        $params[] = $limit;
        $params[] = $offset;

        return Database::select(
            "SELECT e.*,
                    ne.status AS email_status, ne.error_message AS email_error, ne.sent_at AS email_sent_at,
                    nw.status AS whatsapp_status, nw.error_message AS whatsapp_error, nw.sent_at AS whatsapp_sent_at
             FROM support_enquiries e
             LEFT JOIN enquiry_notifications ne ON ne.enquiry_id = e.id AND ne.channel = 'email'
             LEFT JOIN enquiry_notifications nw ON nw.enquiry_id = e.id AND nw.channel = 'whatsapp'
             {$where}
             ORDER BY e.created_at DESC, e.id DESC
             LIMIT ? OFFSET ?",
            $params
        );
    }

    public static function countFiltered(string $status, string $search): int
    {
        [$where, $params] = self::filters($status, $search);
        $row = Database::one("SELECT COUNT(*) AS total FROM support_enquiries e {$where}", $params);

        return (int) ($row['total'] ?? 0);
    }

    public static function update(int $id, string $status, string $notes): void
    {
        Database::execute(
            'UPDATE support_enquiries SET status = ?, admin_notes = ? WHERE id = ?',
            [$status, $notes === '' ? null : $notes, $id]
        );
    }

    public static function countAll(): int
    {
        return (int) (Database::one('SELECT COUNT(*) AS total FROM support_enquiries')['total'] ?? 0);
    }

    public static function countStatus(string $status): int
    {
        $row = Database::one('SELECT COUNT(*) AS total FROM support_enquiries WHERE status = ?', [$status]);

        return (int) ($row['total'] ?? 0);
    }

    public static function countsByStatus(): array
    {
        $rows = Database::select('SELECT status, COUNT(*) AS total FROM support_enquiries GROUP BY status');
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($rows as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }

        return $counts;
    }

    public static function recent(int $limit = 5): array
    {
        return Database::select(
            'SELECT id, name, email, status, created_at FROM support_enquiries ORDER BY created_at DESC, id DESC LIMIT ?',
            [$limit]
        );
    }

    private static function filters(string $status, string $search): array
    {
        $clauses = [];
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $clauses[] = 'e.status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $clauses[] = '(e.name LIKE ? ESCAPE \'\\\\\' OR e.email LIKE ? ESCAPE \'\\\\\' OR e.enquiry LIKE ? ESCAPE \'\\\\\')';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $where = $clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses);

        return [$where, $params];
    }
}
