<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

final class GuestMiddleware
{
    public function handle(Request $request, callable $next): void
    {
        if (current_admin() !== null) {
            Response::redirect('/admin');
        }

        $next($request);
    }
}
