<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function html(string $html, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }

    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        exit;
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . url($path), true, 302);
        exit;
    }

    public static function redirectUrl(string $url): never
    {
        header('Location: ' . $url, true, 302);
        exit;
    }
}
