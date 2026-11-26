<?php

declare(strict_types=1);

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\ActivityLog;
use App\Models\Admin;

function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    $normalised = strtolower((string) $value);

    return match ($normalised) {
        'true', '(true)' => true,
        'false', '(false)' => false,
        'null', '(null)' => null,
        default => $value,
    };
}

function config(string $key, mixed $default = null): mixed
{
    static $loaded = [];
    $segments = explode('.', $key);
    $file = array_shift($segments);
    if ($file === null || $file === '') {
        return $default;
    }

    if (!array_key_exists($file, $loaded)) {
        $path = BASE_PATH . '/config/' . $file . '.php';
        $loaded[$file] = is_file($path) ? require $path : [];
    }

    $value = $loaded[$file];
    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    $base = ($dir === '' || $dir === '.' || $dir === '/') ? '' : $dir;

    return $base;
}

function url(string $path = '/'): string
{
    if (preg_match('#^https?://#i', $path) === 1) {
        return $path;
    }

    $base = base_path();
    $path = '/' . ltrim($path, '/');
    if ($path === '/') {
        return $base === '' ? '/' : $base . '/';
    }

    return $base . $path;
}

function asset(string $path): string
{
    $relative = '/assets/' . ltrim($path, '/');
    $full = BASE_PATH . '/public' . $relative;
    $version = is_file($full) ? (string) filemtime($full) : '1';

    return url($relative) . '?v=' . $version;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function nl(mixed $value): string
{
    return nl2br(e($value), false);
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }

    return (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function is_local(): bool
{
    return config('app.env') === 'local';
}

function openai_configured(): bool
{
    return trim((string) config('openai.api_key')) !== '';
}

function set_request(Request $request): void
{
    $GLOBALS['app_request'] = $request;
}

function request(): Request
{
    if (!isset($GLOBALS['app_request']) || !$GLOBALS['app_request'] instanceof Request) {
        $GLOBALS['app_request'] = Request::capture();
        set_request($GLOBALS['app_request']);
    }

    return $GLOBALS['app_request'];
}

function request_path(): string
{
    return request()->path();
}

function nav_active(string $prefix, bool $exact = false): string
{
    $path = request_path();
    if ($exact) {
        return $path === $prefix ? 'is-active' : '';
    }

    return ($path === $prefix || str_starts_with($path, rtrim($prefix, '/') . '/')) ? 'is-active' : '';
}

function redirect(string $path): never
{
    Response::redirect($path);
}

function back(): never
{
    $target = safe_referer_path();
    if ($target !== null) {
        Response::redirectUrl($target);
    }

    Response::redirect('/');
}

function safe_referer_path(): ?string
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if (!is_string($referer) || $referer === '') {
        return null;
    }

    $parts = parse_url($referer);
    if (!is_array($parts)) {
        return null;
    }

    $host = (string) ($parts['host'] ?? '');
    $serverHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
    $expectedHost = (string) (parse_url('http://' . $serverHost, PHP_URL_HOST) ?: $serverHost);
    if ($host === '' || strcasecmp($host, $expectedHost) !== 0) {
        return null;
    }

    $path = (string) ($parts['path'] ?? '/');
    if (!str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\')) {
        return null;
    }

    $base = base_path();
    if ($base !== '' && !str_starts_with($path, $base)) {
        return null;
    }

    $query = isset($parts['query']) ? '?' . $parts['query'] : '';

    return $path . $query;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['_flash'][$type] = $message;
}

function set_errors(array $errors): void
{
    $_SESSION['_errors'] = $errors;
}

function set_old(array $data): void
{
    unset(
        $data['password'],
        $data['current_password'],
        $data['new_password'],
        $data['new_password_confirmation'],
        $data['_csrf']
    );
    $_SESSION['_old'] = $data;
}

function consume_form_state(): void
{
    pull_flashes();
    form_errors();
    old_bag();
}

function pull_flashes(): array
{
    static $flashes = null;
    if ($flashes === null) {
        $stored = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        $flashes = is_array($stored) ? $stored : [];
    }

    return $flashes;
}

function form_errors(): array
{
    static $errors = null;
    if ($errors === null) {
        $stored = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_errors']);
        $errors = is_array($stored) ? $stored : [];
    }

    return $errors;
}

function field_error(string $name): ?string
{
    $errors = form_errors();

    return isset($errors[$name]) ? (string) $errors[$name] : null;
}

function old_bag(): array
{
    static $old = null;
    if ($old === null) {
        $stored = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
        $old = is_array($stored) ? $stored : [];
    }

    return $old;
}

function old(string $key, string $default = ''): string
{
    $value = old_bag()[$key] ?? $default;

    return is_scalar($value) ? (string) $value : $default;
}

function csrf_token(): string
{
    return \App\Core\Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

    return substr($ip, 0, 45);
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[^\p{L}\p{N}]+/u', '-', $text) ?? '';
    $text = trim($text, '-');

    return $text !== '' ? mb_substr($text, 0, 140) : 'item';
}

function format_datetime(?string $timestamp): string
{
    if ($timestamp === null || $timestamp === '') {
        return '—';
    }

    $date = new DateTimeImmutable($timestamp, new DateTimeZone('UTC'));

    return $date->format('j M Y, H:i');
}

function format_time(?string $timestamp): string
{
    if ($timestamp === null || $timestamp === '') {
        return '';
    }

    $date = new DateTimeImmutable($timestamp, new DateTimeZone('UTC'));

    return $date->format('H:i');
}

function format_day(?string $timestamp): string
{
    if ($timestamp === null || $timestamp === '') {
        return '';
    }

    $date = new DateTimeImmutable($timestamp, new DateTimeZone('UTC'));

    return $date->format('j M');
}

function enquiry_status_label(string $status): string
{
    return match ($status) {
        'new' => 'New',
        'in_progress' => 'In Progress',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
        default => ucfirst($status),
    };
}

function current_admin(): ?array
{
    if (array_key_exists('current_admin_cache', $GLOBALS)) {
        return $GLOBALS['current_admin_cache'];
    }

    $admin = null;
    $id = Session::get('admin_id');
    if (is_int($id) || (is_string($id) && ctype_digit($id))) {
        $admin = Admin::findById((int) $id);
        if ($admin === null || (int) $admin['is_active'] !== 1 || !in_array($admin['role'], ['admin', 'agent'], true)) {
            Session::forget('admin_id');
            $admin = null;
        }
    }

    $GLOBALS['current_admin_cache'] = $admin;

    return $admin;
}

function reset_current_admin(): void
{
    unset($GLOBALS['current_admin_cache']);
}

function can(string $ability): bool
{
    $admin = current_admin();
    if ($admin === null) {
        return false;
    }

    if ($admin['role'] === 'admin') {
        return true;
    }

    $agentAbilities = [
        'dashboard.view',
        'analytics.view',
        'conversations.view',
        'enquiries.manage',
        'knowledge.view',
    ];

    return in_array($ability, $agentAbilities, true);
}

function require_ability(string $ability): void
{
    if (!can($ability)) {
        throw new \App\Core\HttpException('You do not have access to that page.', 403);
    }
}

function redact(string $text): string
{
    foreach (['OPENAI_API_KEY', 'DB_PASSWORD', 'MAIL_PASSWORD', 'WHATSAPP_ACCESS_TOKEN'] as $name) {
        $secret = trim((string) env($name, ''));
        if (strlen($secret) >= 6) {
            $text = str_replace($secret, '[redacted]', $text);
        }
    }

    $text = preg_replace('/sk-[A-Za-z0-9_\-]+/', '[redacted]', $text) ?? $text;
    $text = preg_replace('/Bearer\s+\S+/i', 'Bearer [redacted]', $text) ?? $text;
    $text = preg_replace('/(password[_hash]*\s*[=:]\s*)\S+/i', '$1[redacted]', $text) ?? $text;

    return $text;
}

function notification_status_label(?string $status): string
{
    return match ($status) {
        'pending' => 'Pending',
        'sending' => 'Sending',
        'sent' => 'Sent',
        'failed' => 'Failed',
        'skipped' => 'Not configured',
        default => 'Not recorded',
    };
}

function app_log(string $level, string $message, array $context = []): void
{
    $dir = BASE_PATH . '/storage/logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $safeContext = [];
    foreach ($context as $key => $value) {
        if (is_scalar($value) || $value === null) {
            $safeContext[$key] = redact((string) $value);
        }
    }

    $line = sprintf(
        "[%s] %s %s%s\n",
        gmdate('c'),
        strtoupper($level),
        redact($message),
        $safeContext === [] ? '' : ' ' . json_encode($safeContext, JSON_UNESCAPED_UNICODE)
    );

    file_put_contents($dir . '/app.log', $line, FILE_APPEND);
}

function log_activity(string $action, string $description): void
{
    $admin = current_admin();
    ActivityLog::record($admin ? (int) $admin['id'] : null, $action, $description, client_ip());
}

function page_url(int $page): string
{
    $query = $_GET;
    $query['page'] = $page;
    unset($query['_csrf']);

    return url(request_path()) . '?' . http_build_query($query);
}

function checked(bool $value): string
{
    return $value ? 'checked' : '';
}

function paginate(int $total, int $requestedPage, int $perPage = 10): array
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page = min(max(1, $requestedPage), $pages);

    return [
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'per_page' => $perPage,
        'offset' => ($page - 1) * $perPage,
    ];
}

function message_html(string $markdown): string
{
    $markdown = str_replace(["\r\n", "\r"], "\n", $markdown);
    $slots = [];
    $markdown = preg_replace_callback('/```[^\n]*\n(.*?)```/s', static function (array $match) use (&$slots): string {
        $token = '@@BLOCK' . count($slots) . '@@';
        $slots[$token] = '<pre class="md-pre"><code>' . e(trim($match[1])) . '</code></pre>';

        return $token;
    }, $markdown) ?? $markdown;

    $lines = explode("\n", $markdown);
    $html = [];
    $paragraph = [];
    $listType = null;
    $listItems = [];
    $table = [];

    $flushParagraph = static function () use (&$paragraph, &$html): void {
        if ($paragraph === []) {
            return;
        }
        $html[] = '<p>' . message_inline(implode(' ', $paragraph)) . '</p>';
        $paragraph = [];
    };
    $flushList = static function () use (&$listType, &$listItems, &$html): void {
        if ($listType === null) {
            return;
        }
        $items = '';
        foreach ($listItems as $item) {
            $items .= '<li>' . message_inline($item) . '</li>';
        }
        $html[] = '<' . $listType . '>' . $items . '</' . $listType . '>';
        $listType = null;
        $listItems = [];
    };
    $flushTable = static function () use (&$table, &$html): void {
        if ($table === []) {
            return;
        }
        $head = array_shift($table);
        $header = '';
        foreach ($head ?? [] as $cell) {
            $header .= '<th>' . message_inline($cell) . '</th>';
        }
        $body = '';
        foreach ($table as $row) {
            $body .= '<tr>';
            foreach ($row as $cell) {
                $body .= '<td>' . message_inline($cell) . '</td>';
            }
            $body .= '</tr>';
        }
        $html[] = '<div class="md-table-wrap"><table class="md-table"><thead><tr>' . $header . '</tr></thead><tbody>' . $body . '</tbody></table></div>';
        $table = [];
    };
    $isSeparator = static fn (string $line): bool => preg_match('/^\s*\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)+\|?\s*$/', $line) === 1;

    foreach ($lines as $line) {
        $trim = trim($line);
        if (isset($slots[$trim])) {
            $flushParagraph();
            $flushList();
            $flushTable();
            $html[] = $slots[$trim];
            continue;
        }
        if ($trim === '') {
            $flushParagraph();
            $flushList();
            $flushTable();
            continue;
        }
        if ($isSeparator($trim)) {
            continue;
        }
        if (substr_count($trim, '|') >= 2) {
            $flushParagraph();
            $flushList();
            $table[] = array_map('trim', explode('|', trim($trim, '|')));
            continue;
        }
        if ($table !== []) {
            $flushTable();
        }
        if (preg_match('/^(#{1,3})\s+(.+)$/', $trim, $heading) === 1) {
            $flushParagraph();
            $flushList();
            $level = strlen($heading[1]);
            $html[] = '<h' . $level . '>' . message_inline($heading[2]) . '</h' . $level . '>';
            continue;
        }
        if (preg_match('/^[-*]\s+(.+)$/', $trim, $item) === 1) {
            $flushParagraph();
            if ($listType !== 'ul') {
                $flushList();
                $listType = 'ul';
            }
            $listItems[] = $item[1];
            continue;
        }
        if (preg_match('/^\d+\.\s+(.+)$/', $trim, $item) === 1) {
            $flushParagraph();
            if ($listType !== 'ol') {
                $flushList();
                $listType = 'ol';
            }
            $listItems[] = $item[1];
            continue;
        }
        $flushList();
        $paragraph[] = $trim;
    }

    $flushParagraph();
    $flushList();
    $flushTable();

    return implode('', $html);
}

function message_inline(string $text): string
{
    $text = e(trim($text));
    $text = preg_replace_callback('/`([^`]+)`/', static fn (array $match): string => '<code>' . $match[1] . '</code>', $text) ?? $text;
    $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text) ?? $text;
    $text = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', static function (array $match): string {
        return '<a href="' . $match[2] . '" rel="noopener noreferrer">' . $match[1] . '</a>';
    }, $text) ?? $text;

    return $text;
}
