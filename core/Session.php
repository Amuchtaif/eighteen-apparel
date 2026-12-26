<?php

namespace Core;

class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started) {
            return;
        }
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_samesite', 'Lax');
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
            if ($isHttps) {
                ini_set('session.cookie_secure', '1');
            }
            session_name('eighteen_session');
            session_start();
        }
        self::$started = true;

        // Do not age/wipe flash data on static storage fetches or AJAX requests
        $req = Request::capture();
        $isStorage = str_starts_with($req->path(), '/storage/');
        if (!$isStorage && !$req->expectsJson()) {
            if (isset($_SESSION['_flash_next'])) {
                $_SESSION['_flash_current'] = $_SESSION['_flash_next'];
                unset($_SESSION['_flash_next']);
            } else {
                $_SESSION['_flash_current'] = [];
            }
        } elseif (!isset($_SESSION['_flash_current'])) {
            $_SESSION['_flash_current'] = [];
        }

        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        if (array_key_exists($key, $_SESSION['_flash_current'] ?? [])) {
            return $_SESSION['_flash_current'][$key];
        }
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, mixed $value): void
    {
        self::start();
        $_SESSION['_flash_next'][$key] = $value;
    }

    public static function flashMany(array $data): void
    {
        foreach ($data as $k => $v) {
            self::flash($k, $v);
        }
    }

    public static function flashInput(array $input): void
    {
        unset($input['password'], $input['password_confirmation'], $input['current_password'], $input['_token'], $input['_method']);
        self::flash('_old_input', $input);
    }

    public static function old(string $key, mixed $default = null): mixed
    {
        $old = self::get('_old_input', []);
        return $old[$key] ?? $default;
    }

    public static function errors(): ErrorBag
    {
        $errs = self::get('_errors', []);
        return new ErrorBag(is_array($errs) ? $errs : []);
    }

    public static function csrfToken(): string
    {
        self::start();
        return $_SESSION['_csrf_token'];
    }

    public static function regenerateToken(): void
    {
        self::start();
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    public static function invalidate(): void
    {
        self::start();
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['_flash_current'] = [];
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
}

class ErrorBag
{
    private array $errors;

    public function __construct(array $errors = [])
    {
        $this->errors = $errors;
    }

    public function any(): bool
    {
        return !empty($this->errors);
    }

    public function has(string $field): bool
    {
        return !empty($this->errors[$field]);
    }

    public function first(string $field): ?string
    {
        if (empty($this->errors[$field])) {
            return null;
        }
        $val = $this->errors[$field];
        return is_array($val) ? ($val[0] ?? null) : (string) $val;
    }

    public function all(): array
    {
        $flat = [];
        foreach ($this->errors as $msgs) {
            if (is_array($msgs)) {
                foreach ($msgs as $m) {
                    $flat[] = $m;
                }
            } else {
                $flat[] = (string) $msgs;
            }
        }
        return $flat;
    }

    public function toArray(): array
    {
        return $this->errors;
    }
}
