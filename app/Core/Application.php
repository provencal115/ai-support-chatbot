<?php

declare(strict_types=1);

namespace App\Core;

use PDOException;
use Throwable;

final class Application
{
    public function run(): void
    {
        $request = Request::capture();
        set_request($request);
        $this->sendSecurityHeaders();

        try {
            if ($request->method() === 'POST') {
                $token = $request->input('_csrf');
                if (!is_string($token)) {
                    $token = $request->header('X-CSRF-TOKEN');
                }
                if (!Csrf::check(is_string($token) ? $token : null)) {
                    throw new HttpException('Your session expired. Refresh the page and try again.', 403);
                }
            }

            $router = new Router();
            $register = require BASE_PATH . '/routes/web.php';
            $register($router);
            $router->dispatch($request);
        } catch (HttpException $exception) {
            $this->fail($request, $exception->status, $exception->getMessage());
        } catch (DatabaseException $exception) {
            app_log('error', $exception->getMessage());
            $this->fail($request, 500, $exception->getMessage());
        } catch (PDOException $exception) {
            app_log('error', 'Database query failed', ['code' => (string) $exception->getCode()]);
            $message = 'A database error occurred.';
            $code = (string) $exception->getCode();
            if ($code === '42P01' || str_contains($exception->getMessage(), 'does not exist')) {
                $message = 'The database tables are missing. From the project folder run: C:\\xampp\\php\\php.exe database\\postgresql\\install.php --apply';
            }
            $this->fail($request, 500, $message);
        } catch (Throwable $exception) {
            app_log('error', $exception->getMessage(), [
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            $message = config('app.debug')
                ? 'Something went wrong. ' . $exception->getMessage()
                : 'Something went wrong. Please try again.';
            $this->fail($request, 500, redact($message));
        }
    }

    private function fail(Request $request, int $status, string $message): never
    {
        if ($request->wantsJson()) {
            Response::json(['ok' => false, 'message' => $message], $status);
        }

        $view = match ($status) {
            403 => 'errors/403',
            404 => 'errors/404',
            419 => 'errors/419',
            default => 'errors/500',
        };

        Response::html(View::render($view, [
            'title' => 'Something needs attention',
            'message' => $message,
        ], 'layouts/minimal'), $status);
    }

    private function sendSecurityHeaders(): void
    {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' https://cdn.jsdelivr.net https://fonts.googleapis.com 'unsafe-inline'; font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com data:; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
    }
}
