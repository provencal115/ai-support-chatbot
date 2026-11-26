<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class KnowledgeArticle
{
    public static function adminList(string $search, int $limit, int $offset): array
    {
        [$where, $params] = self::searchClause($search);
        $params[] = $limit;
        $params[] = $offset;

        return Database::select(
            "SELECT a.*, c.name AS category_name
             FROM knowledge_articles a
             INNER JOIN knowledge_categories c ON c.id = a.category_id
             {$where}
             ORDER BY a.updated_at DESC, a.id DESC
             LIMIT ? OFFSET ?",
            $params
        );
    }

    public static function adminCount(string $search): int
    {
        [$where, $params] = self::searchClause($search);
        $row = Database::one(
            "SELECT COUNT(*) AS total
             FROM knowledge_articles a
             INNER JOIN knowledge_categories c ON c.id = a.category_id
             {$where}",
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    public static function find(int $id): ?array
    {
        return Database::one(
            'SELECT a.*, c.name AS category_name
             FROM knowledge_articles a
             INNER JOIN knowledge_categories c ON c.id = a.category_id
             WHERE a.id = ?
             LIMIT 1',
            [$id]
        );
    }

    public static function create(int $categoryId, string $title, string $content, string $type, bool $active): int
    {
        return Database::insert(
            'INSERT INTO knowledge_articles (category_id, title, slug, content, article_type, is_active)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$categoryId, $title, self::uniqueSlug($title), $content, $type, $active ? 1 : 0]
        );
    }

    public static function update(int $id, int $categoryId, string $title, string $content, string $type, bool $active): void
    {
        Database::execute(
            'UPDATE knowledge_articles
             SET category_id = ?, title = ?, slug = ?, content = ?, article_type = ?, is_active = ?
             WHERE id = ?',
            [$categoryId, $title, self::uniqueSlug($title, $id), $content, $type, $active ? 1 : 0, $id]
        );
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM knowledge_articles WHERE id = ?', [$id]);
    }

    public static function toggle(int $id): void
    {
        Database::execute(
            'UPDATE knowledge_articles SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = ?',
            [$id]
        );
    }

    public static function countActive(): int
    {
        $row = Database::one('SELECT COUNT(*) AS total FROM knowledge_articles WHERE is_active = 1');

        return (int) ($row['total'] ?? 0);
    }

    public static function allActive(): array
    {
        return Database::select(
            'SELECT a.id, a.title, a.content, a.article_type, c.name AS category_name
             FROM knowledge_articles a
             INNER JOIN knowledge_categories c ON c.id = a.category_id
             WHERE a.is_active = 1 AND c.is_active = 1
             ORDER BY a.updated_at DESC
             LIMIT 400'
        );
    }

    public static function matchingActive(string $query): array
    {
        return Database::select(
            'SELECT a.id, a.title, a.content, a.article_type, c.name AS category_name
             FROM knowledge_articles a
             INNER JOIN knowledge_categories c ON c.id = a.category_id
             WHERE a.is_active = 1
               AND c.is_active = 1
               AND a.search_vector @@ websearch_to_tsquery(\'english\', ?)
             ORDER BY ts_rank(a.search_vector, websearch_to_tsquery(\'english\', ?)) DESC, a.updated_at DESC
             LIMIT 40',
            [$query, $query]
        );
    }

    public static function titlesForIds(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::select(
            "SELECT id, title FROM knowledge_articles WHERE id IN ({$placeholders})",
            $ids
        );
        $titles = [];
        foreach ($rows as $row) {
            $titles[(int) $row['id']] = (string) $row['title'];
        }

        return $titles;
    }

    private static function searchClause(string $search): array
    {
        if ($search === '') {
            return ['', []];
        }

        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

        return [
            'WHERE a.title LIKE ? ESCAPE \'\\\\\' OR a.content LIKE ? ESCAPE \'\\\\\' OR c.name LIKE ? ESCAPE \'\\\\\'',
            [$like, $like, $like],
        ];
    }

    private static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = slugify($title);
        $slug = $base;
        $suffix = 2;
        while (self::slugTaken($slug, $ignoreId)) {
            $slug = mb_substr($base, 0, 180) . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    private static function slugTaken(string $slug, ?int $ignoreId): bool
    {
        if ($ignoreId === null) {
            $row = Database::one('SELECT id FROM knowledge_articles WHERE slug = ? LIMIT 1', [$slug]);
        } else {
            $row = Database::one('SELECT id FROM knowledge_articles WHERE slug = ? AND id <> ? LIMIT 1', [$slug, $ignoreId]);
        }

        return $row !== null;
    }
}
