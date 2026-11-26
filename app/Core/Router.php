<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];
    private string $prefix = '';
    private array $groupMiddleware = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function group(string $prefix, array $middleware, callable $callback): void
    {
        $previousPrefix = $this->prefix;
        $previousMiddleware = $this->groupMiddleware;
        $this->prefix = rtrim($this->prefix, '/') . '/' . trim($prefix, '/');
        $this->groupMiddleware = array_merge($this->groupMiddleware, $middleware);
        $callback($this);
        $this->prefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }

    public function dispatch(Request $request): void
    {
        $match = $this->match($request->method(), $request->path());
        if ($match === null && $request->method() === 'HEAD') {
            $match = $this->match('GET', $request->path());
        }
        if ($match === null) {
            throw new HttpException('Page not found.', 404);
        }

        $request->setParams($match['params']);
        $handler = $match['handler'];
        $action = static function (Request $request) use ($handler): void {
            [$class, $method] = $handler;
            (new $class())->{$method}($request);
        };

        foreach (array_reverse($match['middleware']) as $class) {
            $next = $action;
            $action = static function (Request $request) use ($class, $next): void {
                (new $class())->handle($request, $next);
            };
        }

        $action($request);
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $full = '/' . trim(rtrim($this->prefix, '/') . '/' . ltrim($path, '/'), '/');
        if ($full === '/') {
            $full = '/';
        }

        $this->routes[] = [
            'method' => $method,
            'path' => $full,
            'handler' => $handler,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];
    }

    private function match(string $method, string $path): ?array
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $pattern = preg_replace('#\{([A-Za-z_][A-Za-z0-9_]*)\}#', '(?P<$1>[^/]+)', $route['path']);
            if (!is_string($pattern) || !preg_match('#^' . $pattern . '$#', $path, $matches)) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (!is_int($key)) {
                    $params[$key] = $value;
                }
            }

            return [
                'handler' => $route['handler'],
                'middleware' => $route['middleware'],
                'params' => $params,
            ];
        }

        return null;
    }
}
