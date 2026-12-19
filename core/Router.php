<?php

namespace Core;

class Router
{
    private static array $routes = [];
    private static array $namedRoutes = [];
    private static ?string $currentRouteName = null;

    public static function add(string $method, string $uri, callable|array $action, ?string $name = null, array $middleware = []): void
    {
        $uri = '/' . trim($uri, '/');
        $regex = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $uri);
        $regex = '#^' . $regex . '$#';

        $route = [
            'method' => strtoupper($method),
            'uri' => $uri,
            'regex' => $regex,
            'action' => $action,
            'name' => $name,
            'middleware' => $middleware,
        ];

        self::$routes[] = $route;
        if ($name !== null) {
            self::$namedRoutes[$name] = $uri;
        }
    }

    public static function get(string $uri, callable|array $action, ?string $name = null, array $middleware = []): void
    {
        self::add('GET', $uri, $action, $name, $middleware);
    }

    public static function post(string $uri, callable|array $action, ?string $name = null, array $middleware = []): void
    {
        self::add('POST', $uri, $action, $name, $middleware);
    }

    public static function put(string $uri, callable|array $action, ?string $name = null, array $middleware = []): void
    {
        self::add('PUT', $uri, $action, $name, $middleware);
    }

    public static function patch(string $uri, callable|array $action, ?string $name = null, array $middleware = []): void
    {
        self::add('PATCH', $uri, $action, $name, $middleware);
    }

    public static function delete(string $uri, callable|array $action, ?string $name = null, array $middleware = []): void
    {
        self::add('DELETE', $uri, $action, $name, $middleware);
    }

    public static function resource(string $prefix, string $controller, string $namePrefix, array $middleware = [], array $except = []): void
    {
        $base = '/' . trim($prefix, '/');
        $param = 'id';

        if (!in_array('index', $except, true)) {
            self::get($base, [$controller, 'index'], "{$namePrefix}.index", $middleware);
        }
        if (!in_array('create', $except, true)) {
            self::get("{$base}/create", [$controller, 'create'], "{$namePrefix}.create", $middleware);
        }
        if (!in_array('store', $except, true)) {
            self::post($base, [$controller, 'store'], "{$namePrefix}.store", $middleware);
        }
        if (!in_array('show', $except, true)) {
            self::get("{$base}/{{$param}}", [$controller, 'show'], "{$namePrefix}.show", $middleware);
        }
        if (!in_array('edit', $except, true)) {
            self::get("{$base}/{{$param}}/edit", [$controller, 'edit'], "{$namePrefix}.edit", $middleware);
        }
        if (!in_array('update', $except, true)) {
            self::put("{$base}/{{$param}}", [$controller, 'update'], "{$namePrefix}.update", $middleware);
            self::patch("{$base}/{{$param}}", [$controller, 'update'], null, $middleware);
        }
        if (!in_array('destroy', $except, true)) {
            self::delete("{$base}/{{$param}}", [$controller, 'destroy'], "{$namePrefix}.destroy", $middleware);
        }
    }

    public static function route(string $name, mixed $params = []): string
    {
        if (!isset(self::$namedRoutes[$name])) {
            throw new \RuntimeException("Route [{$name}] not defined.");
        }
        $uri = self::$namedRoutes[$name];

        if (!is_array($params)) {
            $val = $params instanceof Model ? $params->id : $params;
            $uri = preg_replace('/\{[a-zA-Z0-9_]+\}/', rawurlencode((string) $val), $uri, 1);
        } else {
            $query = [];
            foreach ($params as $k => $v) {
                $val = $v instanceof Model ? $v->id : $v;
                if (is_int($k)) {
                    $uri = preg_replace('/\{[a-zA-Z0-9_]+\}/', rawurlencode((string) $val), $uri, 1);
                } elseif (str_contains($uri, '{' . $k . '}')) {
                    $uri = str_replace('{' . $k . '}', rawurlencode((string) $val), $uri);
                } else {
                    $query[$k] = $val;
                }
            }
            if (!empty($query)) {
                $uri .= '?' . http_build_query($query);
            }
        }

        return url($uri);
    }

    public static function currentRouteName(): ?string
    {
        return self::$currentRouteName;
    }

    public static function routeIs(string ...$patterns): bool
    {
        $current = self::$currentRouteName ?? '';
        foreach ($patterns as $pattern) {
            $regex = '#^' . str_replace('\*', '.*', preg_quote($pattern, '#')) . '$#';
            if (preg_match($regex, $current)) {
                return true;
            }
        }
        return false;
    }

    public static function dispatch(Request $request): void
    {
        $path = $request->path();
        $method = $request->method();

        // Serve /storage/* files from storage/app/public/*
        if (in_array($method, ['GET', 'HEAD'], true) && str_starts_with($path, '/storage/')) {
            self::serveStorageFile(substr($path, 9), $method === 'HEAD');
        }

        // Verify CSRF on state-changing requests
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = $request->csrfToken();
            $expected = Session::csrfToken();
            if (!is_string($token) || $token === '' || !hash_equals($expected, $token)) {
                Response::abort(419, 'Sesi kedaluwarsa (CSRF token tidak valid). Silakan muat ulang halaman.');
            }
        }

        foreach (self::$routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches)) {
                self::$currentRouteName = $route['name'];

                // Run middleware
                foreach ($route['middleware'] as $mw) {
                    self::runMiddleware($mw, $request);
                }

                // Extract named route params
                $params = [];
                foreach ($matches as $k => $v) {
                    if (is_string($k)) {
                        $params[] = urldecode($v);
                    }
                }

                $action = $route['action'];
                if (is_array($action)) {
                    [$class, $methodName] = $action;
                    $controller = new $class();
                    $ref = new \ReflectionMethod($controller, $methodName);
                    $callArgs = [];
                    $paramIdx = 0;
                    foreach ($ref->getParameters() as $p) {
                        $type = $p->getType();
                        if ($type instanceof \ReflectionNamedType && $type->getName() === Request::class) {
                            $callArgs[] = $request;
                        } else {
                            $callArgs[] = $params[$paramIdx++] ?? null;
                        }
                    }
                    $controller->{$methodName}(...$callArgs);
                } else {
                    $action($request, ...$params);
                }
                return;
            }
        }

        Response::abort(404, 'Halaman tidak ditemukan.');
    }

    private static function runMiddleware(string $mw, Request $request): void
    {
        if ($mw === 'auth') {
            if (!Auth::check()) {
                if ($request->expectsJson()) {
                    Response::json(['message' => 'Unauthenticated.'], 401);
                }
                Response::redirect(self::route('login'));
            }
            return;
        }

        if (str_starts_with($mw, 'role:')) {
            $roles = explode(',', substr($mw, 5));
            if (!Auth::check()) {
                if ($request->expectsJson()) {
                    Response::json(['message' => 'Unauthenticated.'], 401);
                }
                Response::redirect(self::route('login'));
            }
            $user = Auth::user();
            if (!$user->is_active || (!$user->hasRole($roles) && !$user->isFullAccess())) {
                if ($request->expectsJson()) {
                    Response::json(['message' => 'Unauthorized role.'], 403);
                }
                Response::abort(403, 'Anda tidak memiliki akses untuk halaman ini.');
            }
            return;
        }

        if ($mw === 'admin.panel') {
            if (!Auth::check()) {
                if ($request->expectsJson()) {
                    Response::json(['message' => 'Unauthenticated.'], 401);
                }
                Response::redirect(self::route('login'));
            }
            $user = Auth::user();
            if (!$user->is_active || !$user->canAccessAdminPanel()) {
                if ($request->expectsJson()) {
                    Response::json(['message' => 'Akses panel admin ditolak.'], 403);
                }
                Response::abort(403, 'Anda tidak memiliki izin mengakses panel operasional.');
            }
            return;
        }

        if (str_starts_with($mw, 'perm:')) {
            $perms = explode('|', substr($mw, 5));
            if (!Auth::check()) {
                if ($request->expectsJson()) {
                    Response::json(['message' => 'Unauthenticated.'], 401);
                }
                Response::redirect(self::route('login'));
            }
            $user = Auth::user();
            if (!$user->is_active || !$user->canAny($perms)) {
                if ($request->expectsJson()) {
                    Response::json(['message' => 'Forbidden: Anda tidak memiliki izin (' . implode(' / ', $perms) . ').'], 403);
                }
                Response::abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk melakukan tindakan ini.');
            }
            return;
        }

        if ($mw === 'dashboard.role') {
            if (!Auth::check()) {
                Response::redirect(self::route('login'));
            }
            $user = Auth::user();
            if (!$user->canAccessAdminPanel()) {
                Response::redirect(self::route('employee.dashboard'));
            }
            if (!$user->isSuperAdmin() && !$user->isFullAccess() && !$user->hasRole(['Owner'])) {
                if ($user->can('production.view')) {
                    Response::redirect(self::route('production.monitoring'));
                }
                if ($user->can('orders.view')) {
                    Response::redirect(self::route('orders.index'));
                }
                Response::redirect(self::route('employee.dashboard'));
            }
            return;
        }
    }

    private static function serveStorageFile(string $relativePath, bool $headOnly = false): never
    {
        $relativePath = rawurldecode($relativePath);
        $relativePath = str_replace(['..', '\\', "\0"], ['', '/', ''], $relativePath);
        $fullPath = realpath(BASE_PATH . '/storage/app/public/' . ltrim($relativePath, '/'));
        $baseDir = realpath(BASE_PATH . '/storage/app/public');

        if (
            !$fullPath
            || !$baseDir
            || !str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR)
            || !is_file($fullPath)
        ) {
            Response::abort(404, 'Berkas tidak ditemukan.');
        }

        $mime = function_exists('mime_content_type') ? (string) mime_content_type($fullPath) : 'application/octet-stream';
        $safeInline = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: public, max-age=86400');
        if (!in_array($mime, $safeInline, true)) {
            $downloadName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($fullPath));
            header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        }
        if (!$headOnly) {
            readfile($fullPath);
        }
        exit;
    }
}
