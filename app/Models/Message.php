<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Message
{
    public static function forConversation(int $conversationId): array
    {
        return Database::select(
            'SELECT * FROM messages WHERE conversation_id = ? ORDER BY id ASC',
            [$conversationId]
        );
    }

    public static function create(
        int $conversationId,
        string $sender,
        string $content,
        string $responseMode = 'system',
        bool $unanswered = false,
        bool $suggestHuman = false,
        ?array $articleIds = null
    ): int {
        return Database::insert(
            'INSERT INTO messages
                (conversation_id, sender, content, response_mode, is_unanswered, suggest_human, knowledge_article_ids)
             VALUES (?, ?, ?, ?, ?, ?, ?::jsonb)',
            [
                $conversationId,
                $sender,
                $content,
                $responseMode,
                $unanswered ? 1 : 0,
                $suggestHuman ? 1 : 0,
                $articleIds === null ? null : json_encode(array_values($articleIds)),
            ]
        );
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM messages WHERE id = ? LIMIT 1', [$id]);
    }

    public static function deleteForConversation(int $conversationId): void
    {
        Database::execute('DELETE FROM messages WHERE conversation_id = ?', [$conversationId]);
    }

    public static function deleteOne(int $id, int $conversationId): void
    {
        Database::execute('DELETE FROM messages WHERE id = ? AND conversation_id = ?', [$id, $conversationId]);
    }

    public static function latestCustomerDuplicate(int $conversationId, string $content): bool
    {
        $row = Database::one(
            "SELECT id FROM messages
             WHERE conversation_id = ? AND sender = 'customer' AND content = ?
               AND created_at > (CURRENT_TIMESTAMP - INTERVAL '2 seconds')
             LIMIT 1",
            [$conversationId, $content]
        );

        return $row !== null;
    }

    public static function feedbackMap(array $messageIds, int $customerId): array
    {
        if ($messageIds === [] || $customerId < 1) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($messageIds), '?'));
        $rows = Database::select(
            "SELECT message_id, rating FROM message_feedback WHERE customer_id = ? AND message_id IN ({$placeholders})",
            array_merge([$customerId], $messageIds)
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['message_id']] = (int) $row['rating'];
        }

        return $map;
    }

    public static function countBySender(string $sender): int
    {
        $row = Database::one('SELECT COUNT(*) AS total FROM messages WHERE sender = ?', [$sender]);

        return (int) ($row['total'] ?? 0);
    }

    public static function countUnanswered(): int
    {
        $row = Database::one('SELECT COUNT(*) AS total FROM messages WHERE is_unanswered = 1');

        return (int) ($row['total'] ?? 0);
    }

    public static function unansweredByDay(): array
    {
        return Database::select(
            'SELECT DATE(created_at) AS day, COUNT(*) AS total
             FROM messages
             WHERE is_unanswered = 1 AND created_at >= (CURRENT_DATE - 13)
             GROUP BY DATE(created_at)
             ORDER BY day ASC'
        );
    }

    public static function topQuestions(int $limit = 6): array
    {
        return Database::select(
            'SELECT LOWER(TRIM(content)) AS question, COUNT(*) AS total
             FROM messages
             WHERE sender = ?
             GROUP BY LOWER(TRIM(content))
             ORDER BY total DESC, question ASC
             LIMIT ?',
            ['customer', $limit]
        );
    }

    public static function recentUnanswered(int $limit = 8): array
    {
        return Database::select(
            'SELECT q.content AS question, a.created_at, a.conversation_id
             FROM messages a
             INNER JOIN messages q ON q.id = (
                 SELECT id FROM messages
                 WHERE conversation_id = a.conversation_id AND sender = ? AND id < a.id
                 ORDER BY id DESC
                 LIMIT 1
             )
             WHERE a.is_unanswered = 1
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT ?',
            ['customer', $limit]
        );
    }

    public static function countWithSources(): int
    {
        $row = Database::one(
            "SELECT COUNT(*) AS total
             FROM messages
             WHERE jsonb_typeof(knowledge_article_ids) = 'array'
               AND jsonb_array_length(knowledge_article_ids) > 0"
        );

        return (int) ($row['total'] ?? 0);
    }

    public static function topCitedArticles(int $limit = 6): array
    {
        return Database::select(
            "SELECT a.title, COUNT(*) AS total
             FROM messages m
             CROSS JOIN LATERAL jsonb_array_elements_text(m.knowledge_article_ids) AS cited(article_id)
             INNER JOIN knowledge_articles a ON a.id = cited.article_id::integer
             WHERE jsonb_typeof(m.knowledge_article_ids) = 'array'
             GROUP BY a.title
             ORDER BY total DESC, a.title ASC
             LIMIT ?",
            [$limit]
        );
    }

    public static function presentMany(array $messages, int $customerId = 0): array
    {
        $ids = [];
        foreach ($messages as $message) {
            $decoded = json_decode((string) ($message['knowledge_article_ids'] ?? ''), true);
            if (is_array($decoded)) {
                foreach ($decoded as $id) {
                    if (is_numeric($id)) {
                        $ids[] = (int) $id;
                    }
                }
            }
        }

        $titles = KnowledgeArticle::titlesForIds(array_values(array_unique($ids)));
        $messageIds = array_map(static fn (array $message): int => (int) $message['id'], $messages);
        $feedback = self::feedbackMap($messageIds, $customerId);
        $presented = [];
        foreach ($messages as $message) {
            $sources = [];
            $decoded = json_decode((string) ($message['knowledge_article_ids'] ?? ''), true);
            if (is_array($decoded)) {
                foreach ($decoded as $id) {
                    $id = (int) $id;
                    if (isset($titles[$id])) {
                        $sources[] = ['id' => $id, 'title' => $titles[$id]];
                    }
                }
            }

            $presented[] = [
                'id' => (int) $message['id'],
                'sender' => (string) $message['sender'],
                'content' => (string) $message['content'],
                'created_at' => (string) $message['created_at'],
                'created_label' => format_time((string) $message['created_at']),
                'response_mode' => (string) $message['response_mode'],
                'suggest_human' => (int) $message['suggest_human'] === 1,
                'is_unanswered' => (int) $message['is_unanswered'] === 1,
                'feedback' => $feedback[(int) $message['id']] ?? null,
                'sources' => $sources,
            ];
        }

        return $presented;
    }
}
