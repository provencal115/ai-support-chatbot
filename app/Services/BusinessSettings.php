<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ApplicationSetting;

final class BusinessSettings
{
    public const DEFAULTS = [
        'business_name' => 'Lumen & Co.',
        'assistant_name' => 'AI Support Assistant',
        'welcome_message' => "Hello! Welcome to AI Support Assistant. I'm here to help answer your questions. What would you like to know today?",
        'support_email' => 'provencalisaac30@gmail.com',
        'support_phone' => '+233558478203',
        'business_hours' => 'Monday to Friday, 09:00–17:30 UK time. Saturday 10:00–14:00. Closed Sunday.',
    ];

    public static function get(string $key): string
    {
        $value = ApplicationSetting::get($key);
        if ($value === null || $value === '') {
            return self::DEFAULTS[$key] ?? '';
        }

        return $value;
    }

    public static function managed(): array
    {
        $settings = [];
        foreach (self::DEFAULTS as $key => $default) {
            $settings[$key] = self::get($key);
        }

        return $settings;
    }

    public static function save(array $values): void
    {
        $clean = [];
        foreach (self::DEFAULTS as $key => $default) {
            if (array_key_exists($key, $values)) {
                $clean[$key] = trim((string) $values[$key]);
            }
        }
        ApplicationSetting::setMany($clean);
    }

    public static function profileText(): string
    {
        $settings = self::managed();

        return "Business name: {$settings['business_name']}\n"
            . "Public email: {$settings['support_email']}\n"
            . "Public phone: {$settings['support_phone']}\n"
            . "Hours: {$settings['business_hours']}";
    }
}
