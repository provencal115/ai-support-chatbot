<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class KnowledgeCategory
{
    public static function all(): array
    {
        return Database::select(
            'SELECT c.*, (SELECT COUNT(*) FROM knowledge_articles a WHERE a.category_id = c.id) AS article_count
             FROM knowledge_categories c
             ORDER BY c.sort_order ASC, c.name ASC'
        );
    }

    public static function options(): array
    {
        return Database::select(
            'SELECT id, name FROM knowledge_categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC'
        );
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM knowledge_categories WHERE id = ? LIMIT 1', [$id]);
    }

    public static function create(string $name, string $description, int $sortOrder, bool $active): int
    {
        return Database::insert(
            'INSERT INTO knowledge_categories (name, slug, description, sort_order, is_active) VALUES (?, ?, ?, ?, ?)',
            [$name, self::uniqueSlug($name), $description, $sortOrder, $active ? 1 : 0]
        );
    }

    public static function update(int $id, string $name, string $description, int $sortOrder, bool $active): void
    {
        Database::execute(
            'UPDATE knowledge_categories SET name = ?, slug = ?, description = ?, sort_order = ?, is_active = ? WHERE id = ?',
            [$name, self::uniqueSlug($name, $id), $description, $sortOrder, $active ? 1 : 0, $id]
        );
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM knowledge_categories WHERE id = ?', [$id]);
    }

    public static function articleCount(int $id): int
    {
        $row = Database::one('SELECT COUNT(*) AS total FROM knowledge_articles WHERE category_id = ?', [$id]);

        return (int) ($row['total'] ?? 0);
    }

    private static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = slugify($name);
        $slug = $base;
        $suffix = 2;
        while (self::slugTaken($slug, $ignoreId)) {
            $slug = mb_substr($base, 0, 130) . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    private static function slugTaken(string $slug, ?int $ignoreId): bool
    {
        if ($ignoreId === null) {
            $row = Database::one('SELECT id FROM knowledge_categories WHERE slug = ? LIMIT 1', [$slug]);
        } else {
            $row = Database::one('SELECT id FROM knowledge_categories WHERE slug = ? AND id <> ? LIMIT 1', [$slug, $ignoreId]);
        }

        return $row !== null;
    }
}
