<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

final class NotificationSafety
{
    public static function header(string $value): string
    {
        return trim(str_replace(["\r", "\n", "\0"], '', $value));
    }

    public static function emailAddress(string $value): ?string
    {
        $value = self::header($value);
        if ($value === '' || preg_match('/[\s,;<>]/', $value) === 1) {
            return null;
        }
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return $value;
    }

    public static function publicError(string $message): string
    {
        $message = redact($message);
        $message = preg_replace('/Bearer\s+\S+/i', 'Bearer [redacted]', $message) ?? $message;
        $message = preg_replace('/(access_token|password|secret|token|authorization)\s*[=:]\s*\S+/i', '$1=[redacted]', $message) ?? $message;
        $message = str_replace(["\r", "\n", "\0"], ' ', $message);
        $message = trim($message);
        if ($message === '') {
            $message = 'The notification could not be sent.';
        }
        if (mb_strlen($message) > 480) {
            $message = mb_substr($message, 0, 480);
        }

        return $message;
    }

    public static function whatsappParameter(string $value): string
    {
        $value = str_replace(["\r", "\n", "\t"], ' ', $value);
        $value = preg_replace('/ {5,}/', '    ', $value) ?? $value;
        $value = trim($value);
        if ($value === '') {
            $value = '-';
        }
        if (mb_strlen($value) > 900) {
            $value = mb_substr($value, 0, 900);
        }

        return $value;
    }

    public static function submittedAt(array $enquiry): string
    {
        try {
            $moment = new DateTimeImmutable((string) ($enquiry['created_at'] ?? 'now'));
        } catch (\Exception) {
            $moment = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        }

        return $moment->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i') . ' UTC';
    }
}
