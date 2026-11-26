<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ApplicationSetting
{
    private static ?array $cache = null;

    public static function get(string $key): ?string
    {
        $all = self::all();

        return array_key_exists($key, $all) ? $all[$key] : null;
    }

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $rows = Database::select('SELECT setting_key, setting_value FROM application_settings');
        $settings = [];
        foreach ($rows as $row) {
            $settings[(string) $row['setting_key']] = $row['setting_value'] === null ? '' : (string) $row['setting_value'];
        }
        self::$cache = $settings;

        return self::$cache;
    }

    public static function setMany(array $values): void
    {
        Database::transaction(static function () use ($values): void {
            foreach ($values as $key => $value) {
                Database::execute(
                    'INSERT INTO application_settings (setting_key, setting_value) VALUES (?, ?)
                     ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value',
                    [(string) $key, (string) $value]
                );
            }
        });
        self::$cache = null;
    }
}
