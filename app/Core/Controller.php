<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function render(string $view, array $data = [], string $layout = 'layouts/customer'): void
    {
        Response::html(View::render($view, $data, $layout));
    }

    protected function json(array $data, int $status = 200): never
    {
        Response::json($data, $status);
    }

    protected function redirect(string $path): never
    {
        Response::redirect($path);
    }

    protected function failValidation(Request $request, array $errors): never
    {
        if ($request->wantsJson()) {
            $first = $errors === [] ? 'Check the form and try again.' : (string) array_values($errors)[0];
            $this->json(['ok' => false, 'message' => $first, 'errors' => $errors], 422);
        }

        set_errors($errors);
        set_old($request->all());
        back();
    }
}
