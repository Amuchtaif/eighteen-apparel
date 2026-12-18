<?php

use Core\Auth;
use Core\DateTimeHelper;
use Core\Env;
use Core\Request;
use Core\Response;
use Core\Router;
use Core\Session;
use Core\View;

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function env(string $key, mixed $default = null): mixed
{
    return Env::get($key, $default);
}

function config(string $key, mixed $default = null): mixed
{
    static $cache = [];
    $parts = explode('.', $key);
    $file = array_shift($parts);

    if (!isset($cache[$file])) {
        $path = BASE_PATH . '/config/' . $file . '.php';
        $cache[$file] = is_file($path) ? (require $path) : [];
    }

    $val = $cache[$file];
    foreach ($parts as $segment) {
        if (is_array($val) && array_key_exists($segment, $val)) {
            $val = $val[$segment];
        } else {
            return $default;
        }
    }
    return $val;
}

function base_url_prefix(): string
{
    return Request::baseUrlPath();
}

function url(string $path = '/'): string
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    $prefix = base_url_prefix();
    $clean = '/' . ltrim($path, '/');
    return $prefix . $clean;
}

function asset(string $path): string
{
    $clean = ltrim($path, '/');
    return url('/' . $clean);
}

function storage_url(?string $path): string
{
    if (!$path) {
        return '';
    }
    return url('/storage/' . ltrim($path, '/'));
}

function route(string $name, mixed $params = []): string
{
    return Router::route($name, $params);
}

function route_is(string ...$patterns): bool
{
    return Router::routeIs(...$patterns);
}

function csrf_token(): string
{
    return Session::csrfToken();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
}

function session_get(string $key, mixed $default = null): mixed
{
    return Session::get($key, $default);
}

function old(string $key, mixed $default = null): mixed
{
    return Session::old($key, $default);
}

function auth_check(): bool
{
    return Auth::check();
}

function auth_user(): ?\App\Models\User
{
    return Auth::user();
}

function auth_id(): ?int
{
    return Auth::id();
}

function can(string $permission): bool
{
    $user = Auth::user();
    return $user ? $user->can($permission) : false;
}

function can_any(array $permissions): bool
{
    $user = Auth::user();
    return $user ? $user->canAny($permissions) : false;
}

function request(): Request
{
    return Request::capture();
}

function view(string $name, array $data = []): void
{
    View::render($name, $data);
}

function now(): DateTimeHelper
{
    return DateTimeHelper::now();
}

function today(): DateTimeHelper
{
    return DateTimeHelper::today();
}

function redirect(string $url, array $flash = []): never
{
    Response::redirect($url, $flash);
}

function redirect_route(string $name, mixed $params = [], array $flash = []): never
{
    Response::redirect(Router::route($name, $params), $flash);
}

function back(array $flash = [], bool $withInput = false): never
{
    Response::back($flash, $withInput);
}
