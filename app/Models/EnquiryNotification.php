<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class EnquiryNotification
{
    public static function claim(int $enquiryId, string $channel): bool
    {
        self::assertChannel($channel);
        $row = Database::one(
            "INSERT INTO enquiry_notifications (enquiry_id, channel, status)
             VALUES (?, ?, 'sending')
             ON CONFLICT (enquiry_id, channel) DO UPDATE
             SET status = 'sending', error_message = NULL, updated_at = CURRENT_TIMESTAMP
             WHERE enquiry_notifications.status IN ('pending', 'failed', 'skipped')
             RETURNING id",
            [$enquiryId, $channel]
        );

        return $row !== null;
    }

    public static function finish(int $enquiryId, string $channel, string $status, ?string $error): void
    {
        self::assertChannel($channel);
        if (!in_array($status, ['sent', 'failed', 'skipped'], true)) {
            $status = 'failed';
        }
        if ($status === 'sent') {
            Database::execute(
                "UPDATE enquiry_notifications
                 SET status = 'sent', error_message = NULL, sent_at = CURRENT_TIMESTAMP
                 WHERE enquiry_id = ? AND channel = ? AND status = 'sending'",
                [$enquiryId, $channel]
            );

            return;
        }

        Database::execute(
            "UPDATE enquiry_notifications
             SET status = ?, error_message = ?, sent_at = NULL
             WHERE enquiry_id = ? AND channel = ? AND status = 'sending'",
            [$status, $error, $enquiryId, $channel]
        );
    }

    public static function status(int $enquiryId, string $channel): ?string
    {
        self::assertChannel($channel);
        $row = Database::one(
            'SELECT status FROM enquiry_notifications WHERE enquiry_id = ? AND channel = ? LIMIT 1',
            [$enquiryId, $channel]
        );

        return $row === null ? null : (string) $row['status'];
    }

    public static function countFor(int $enquiryId, string $channel): int
    {
        self::assertChannel($channel);
        $row = Database::one(
            'SELECT COUNT(*) AS total FROM enquiry_notifications WHERE enquiry_id = ? AND channel = ?',
            [$enquiryId, $channel]
        );

        return (int) ($row['total'] ?? 0);
    }

    private static function assertChannel(string $channel): void
    {
        if (!in_array($channel, ['email', 'whatsapp'], true)) {
            throw new \InvalidArgumentException('Unknown notification channel.');
        }
    }
}
