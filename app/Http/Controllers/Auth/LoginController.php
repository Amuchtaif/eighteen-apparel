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

        $email = trim((string) $request->input('email'));
        $password = (string) $request->input('password');
        $user = User::firstWhere('email', $email);

        if (!$user || !$user->is_active) {
            Session::flash('_errors', ['email' => ['Akun tidak ditemukan atau sedang nonaktif. Silakan hubungi admin.']]);
            Response::back([], true);
        }

        $isCustomer = $user->role && $user->role->name === 'Customer';
        if ($isCustomer) {
            Session::flash('_errors', ['email' => ['Halaman ini khusus untuk login staf dan admin.']]);
            Response::back([], true);
        }

        if (Auth::attempt(['email' => $email, 'password' => $password], $request->filled('remember'))) {
            $user->update(['last_login_at' => now()->toDateTimeString()]);
            $this->redirectUser($user);
        }

        Session::flash('_errors', ['email' => ['Email atau kata sandi yang Anda masukkan salah.']]);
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
