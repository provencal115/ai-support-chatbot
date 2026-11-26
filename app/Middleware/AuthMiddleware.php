<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

final class AuthMiddleware
{
    public function handle(Request $request, callable $next): void
    {
        $admin = current_admin();
        if ($admin === null) {
            if ($request->wantsJson()) {
                Response::json(['ok' => false, 'message' => 'Please sign in.'], 401);
            }
            set_flash('error', 'Please sign in to continue.');
            Response::redirect('/admin/login');
        }

        $next($request);
    }
}
