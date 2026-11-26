<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class MessageFeedback
{
    public static function save(int $messageId, int $customerId, int $rating): void
    {
        $existing = Database::one(
            'SELECT rating FROM message_feedback WHERE message_id = ? AND customer_id = ? LIMIT 1',
            [$messageId, $customerId]
        );
        if ($existing !== null && (int) $existing['rating'] === $rating) {
            Database::execute(
                'DELETE FROM message_feedback WHERE message_id = ? AND customer_id = ?',
                [$messageId, $customerId]
            );

            return;
        }

        Database::execute(
            'INSERT INTO message_feedback (message_id, customer_id, rating)
             VALUES (?, ?, ?)
             ON CONFLICT (message_id, customer_id)
             DO UPDATE SET rating = EXCLUDED.rating',
            [$messageId, $customerId, $rating]
        );
    }
}
