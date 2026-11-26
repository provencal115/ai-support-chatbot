<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\KnowledgeArticle;

final class KnowledgeRetrievalService
{
    private const STOP = [
        'the', 'a', 'an', 'and', 'or', 'to', 'of', 'for', 'in', 'on', 'is', 'are', 'i', 'you', 'we',
        'do', 'does', 'how', 'what', 'when', 'where', 'can', 'my', 'your', 'please', 'me', 'our', 'us',
        'it', 'this', 'that', 'with', 'about', 'from', 'at', 'be', 'am', 'was', 'were', 'have', 'has',
        'had', 'would', 'could', 'should', 'there', 'any', 'which', 'who', 'whom', 'why', 'into', 'over',
        'after', 'before', 'just', 'like', 'want', 'need', 'know', 'tell',
    ];

    public function search(string $query, int $limit = 5): array
    {
        $terms = $this->terms($query);
        if ($terms === []) {
            return [];
        }

        $phrase = mb_strtolower(trim($query));
        $candidates = KnowledgeArticle::matchingActive($query);
        if ($candidates === []) {
            $candidates = KnowledgeArticle::allActive();
        }
        $scored = [];
        foreach ($candidates as $article) {
            $title = mb_strtolower((string) $article['title']);
            $body = mb_strtolower((string) $article['content']);
            $score = 0;
            if ($phrase !== '' && str_contains($title, $phrase)) {
                $score += 12;
            }
            if ($phrase !== '' && str_contains($body, $phrase)) {
                $score += 6;
            }
            foreach ($terms as $term) {
                if (str_contains($title, $term)) {
                    $score += 5;
                }
                if (str_contains($body, $term)) {
                    $score += 2;
                }
            }
            if (($article['article_type'] ?? '') === 'faq') {
                $score += 1;
            }
            if ($score >= 3) {
                $article['score'] = $score;
                $scored[] = $article;
            }
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, $limit);
    }

    public function terms(string $query): array
    {
        $query = mb_strtolower($query);
        $query = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $query) ?? '';
        $parts = preg_split('/\s+/u', trim($query)) ?: [];
        $terms = [];
        foreach ($parts as $part) {
            if (mb_strlen($part) < 3 || in_array($part, self::STOP, true)) {
                continue;
            }
            $terms[] = $part;
        }

        return array_values(array_unique($terms));
    }

    public function excerpts(array $articles): string
    {
        if ($articles === []) {
            return 'No relevant knowledge base articles were found.';
        }

        $blocks = [];
        foreach (array_values($articles) as $index => $article) {
            $body = trim((string) $article['content']);
            if (mb_strlen($body) > 1500) {
                $body = mb_substr($body, 0, 1500) . '…';
            }
            $blocks[] = '[' . ($index + 1) . '] ' . $article['title'] . ' (' . $article['category_name'] . ")\n" . $body;
        }

        return implode("\n\n", $blocks);
    }
}
