<?php

namespace Core;

use App\Models\User;

class Auth
{
    private static ?User $cachedUser = null;
    private static bool $resolved = false;

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int) $u->id : null;
    }

    public static function user(): ?User
    {
        if (self::$resolved) {
            return self::$cachedUser;
        }
        self::$resolved = true;

        Session::start();
        $userId = $_SESSION['auth_user_id'] ?? null;
        if (!$userId) {
            self::$cachedUser = null;
            return null;
        }

        $user = User::find((int) $userId);
        if (!$user || !$user->is_active) {
            unset($_SESSION['auth_user_id']);
            self::$cachedUser = null;
            return null;
        }

        self::$cachedUser = $user;
        return $user;
    }

    public static function attempt(array $credentials, bool $remember = false): bool
    {
        $email = $credentials['email'] ?? '';
        $password = $credentials['password'] ?? '';

        $user = User::firstWhere('email', $email);
        if (!$user || !$user->is_active) {
            return false;
        }

        $hashed = (string) $user->getRawAttribute('password', '');
        if (!password_verify($password, $hashed)) {
            return false;
        }

        self::login($user, $remember);
        return true;
    }

    public static function login(User $user, bool $remember = false): void
    {
        Session::start();
        Session::regenerate();
        Session::regenerateToken();
        if ($remember && session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), session_id(), [
                'expires' => time() + (60 * 60 * 24 * 30),
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?: '',
                'secure' => (bool) $params['secure'],
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        $_SESSION['auth_user_id'] = (int) $user->id;
        self::$cachedUser = $user;
        self::$resolved = true;
    }

    public static function logout(): void
    {
        Session::start();
        unset($_SESSION['auth_user_id']);
        self::$cachedUser = null;
        self::$resolved = true;
        Session::invalidate();
        Session::regenerateToken();
    }
}
