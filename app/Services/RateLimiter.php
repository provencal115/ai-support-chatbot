<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class RateLimiter
{
    public function tooMany(string $key, int $max, int $windowSeconds): bool
    {
        return $this->count($key, $windowSeconds) >= $max;
    }

    public function hit(string $key, int $windowSeconds): int
    {
        $storageKey = $this->storageKey($key);
        $now = gmdate('Y-m-d H:i:s');
        $threshold = gmdate('Y-m-d H:i:s', time() - $windowSeconds);

        Database::execute(
            'INSERT INTO rate_limits (limiter_key, hits, window_start) VALUES (?, 1, ?)
             ON CONFLICT (limiter_key) DO UPDATE
                SET hits = CASE WHEN rate_limits.window_start < ? THEN 1 ELSE rate_limits.hits + 1 END,
                    window_start = CASE WHEN rate_limits.window_start < ? THEN ? ELSE rate_limits.window_start END',
            [$storageKey, $now, $threshold, $threshold, $now]
        );

        return $this->count($key, $windowSeconds);
    }

    public function clear(string $key): void
    {
        Database::execute('DELETE FROM rate_limits WHERE limiter_key = ?', [$this->storageKey($key)]);
    }

    public function count(string $key, int $windowSeconds): int
    {
        $threshold = gmdate('Y-m-d H:i:s', time() - $windowSeconds);
        $row = Database::one(
            'SELECT hits FROM rate_limits WHERE limiter_key = ? AND window_start >= ? LIMIT 1',
            [$this->storageKey($key), $threshold]
        );

        return (int) ($row['hits'] ?? 0);
    }

    private function storageKey(string $key): string
    {
        return hash('sha256', $key);
    }
}
