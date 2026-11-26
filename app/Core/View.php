<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/customer'): string
    {
        consume_form_state();
        $content = self::capture(self::path($view), $data);
        if ($layout === null) {
            return $content;
        }

        return self::capture(self::path($layout), array_merge($data, ['content' => $content]));
    }

    private static function path(string $view): string
    {
        $file = BASE_PATH . '/app/Views/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View not found.');
        }

        return $file;
    }

    private static function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;

        return ob_get_clean() ?: '';
    }
}
