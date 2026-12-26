<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RoleRedirectService;
use Core\Auth;
use Core\Request;
use Core\Response;
use Core\Session;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    private function throttleFile(string $key): string
    {
        $dir = BASE_PATH . '/storage/framework/cache/data';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir . '/login_' . hash('sha256', $key) . '.json';
    }

    private function isRateLimited(string $key, int &$retryAfter = 0): bool
    {
        $file = $this->throttleFile($key);
        if (!is_file($file)) {
            return false;
        }
        $data = @json_decode((string) @file_get_contents($file), true);
        if (!is_array($data)) {
            return false;
        }
        $now = time();
        $resetAt = (int) ($data['reset_at'] ?? 0);
        if ($now >= $resetAt) {
            @unlink($file);
            return false;
        }
        if ((int) ($data['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            $retryAfter = max(1, $resetAt - $now);
            return true;
        }
        return false;
    }

    private function hitRateLimit(string $key): void
    {
        $file = $this->throttleFile($key);
        $now = time();
        $data = ['attempts' => 0, 'reset_at' => $now + self::DECAY_SECONDS];
        if (is_file($file)) {
            $existing = @json_decode((string) @file_get_contents($file), true);
            if (is_array($existing) && $now < (int) ($existing['reset_at'] ?? 0)) {
                $data = $existing;
            }
        }
        $data['attempts'] = (int) ($data['attempts'] ?? 0) + 1;
        @file_put_contents($file, json_encode($data), LOCK_EX);
    }

    private function clearRateLimit(string $key): void
    {
        $file = $this->throttleFile($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public function showLoginForm(): void
    {
        if (Auth::check()) {
            $this->redirectUser(Auth::user());
        }
        view('auth.login');
    }

    public function login(Request $request): void
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');
        $throttleKey = $request->ip() . '|' . $email;

        $retryAfter = 0;
        if ($this->isRateLimited($throttleKey, $retryAfter)) {
            Session::flash('_errors', ['email' => ["Terlalu banyak percobaan login. Silakan coba lagi dalam {$retryAfter} detik."]]);
            Response::back([], true);
        }

        $user = User::firstWhere('email', $email);
        $isCustomer = $user && $user->role && $user->role->name === 'Customer';

        if (!$user || !$user->is_active || $isCustomer) {
            $this->hitRateLimit($throttleKey);
            Session::flash('_errors', ['email' => ['Email atau kata sandi tidak valid, atau akun tidak memiliki akses.']]);
            Response::back([], true);
        }

        if (Auth::attempt(['email' => $email, 'password' => $password], $request->filled('remember'))) {
            $this->clearRateLimit($throttleKey);
            $user->update(['last_login_at' => now()->toDateTimeString()]);
            $this->redirectUser($user);
        }

        $this->hitRateLimit($throttleKey);
        Session::flash('_errors', ['email' => ['Email atau kata sandi tidak valid, atau akun tidak memiliki akses.']]);
        Response::back([], true);
    }

    public function logout(Request $request): void
    {
        Auth::logout();
        redirect_route('login');
    }

    protected function redirectUser(User $user): never
    {
        redirect((new RoleRedirectService())->getDashboardRoute($user));
    }
}
