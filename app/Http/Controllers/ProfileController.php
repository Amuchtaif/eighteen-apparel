<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Core\Auth;
use Core\Request;
use Core\Response;
use Core\Session;

class ProfileController extends Controller
{
    public function edit(): void
    {
        $user = Auth::user();
        view('settings.edit', compact('user'));
    }

    public function update(Request $request): void
    {
        $user = Auth::user();

        $rules = [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
        ];

        if ($request->filled('password')) {
            $rules['current_password'] = 'required|string';
            $rules['password'] = 'required|string|min:8|confirmed';
        }

        $request->validate($rules);

        $updateData = [
            'name' => $request->input('name'),
            'phone' => $request->input('phone'),
            'email' => $request->input('email'),
        ];

        $passwordChanged = false;
        if ($request->filled('password')) {
            $hashed = (string) $user->getRawAttribute('password', '');
            if (!password_verify((string) $request->input('current_password'), $hashed)) {
                Session::flash('_errors', ['current_password' => ['Kata sandi saat ini tidak cocok.']]);
                Response::back([], true);
            }
            $updateData['password'] = password_hash((string) $request->input('password'), PASSWORD_BCRYPT, ['cost' => 12]);
            $passwordChanged = true;
        }

        $user->update($updateData);

        if ($passwordChanged) {
            Session::regenerate();
            Session::regenerateToken();
            AuditLogService::record(
                'profile.password_changed',
                'user',
                $user->id,
                null,
                ['email' => (string) $user->email],
                'User mengganti kata sandi akun sendiri',
                (int) $user->id
            );
        }

        redirect_route('settings.edit', [], ['success' => 'Informasi akun berhasil diperbarui.']);
    }
}
