<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Core\Auth;
use Core\Request;
use Core\Response;
use Core\Session;

class ProfileController extends Controller
{
    public function edit(): void
    {
        $user = Auth::user();
        $whatsappNumber = Setting::getValue('whatsapp_number', '6281234567890');
        view('settings.edit', compact('user', 'whatsappNumber'));
    }

    public function update(Request $request): void
    {
        $user = Auth::user();

        $rules = [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'whatsapp_number' => 'required|string|max:50',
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

        if ($request->filled('password')) {
            $hashed = (string) $user->getRawAttribute('password', '');
            if (!password_verify((string) $request->input('current_password'), $hashed)) {
                Session::flash('_errors', ['current_password' => ['Kata sandi saat ini tidak cocok.']]);
                Response::back([], true);
            }
            $updateData['password'] = password_hash((string) $request->input('password'), PASSWORD_BCRYPT, ['cost' => 12]);
        }

        $user->update($updateData);
        Setting::setValue('whatsapp_number', $request->input('whatsapp_number'));

        redirect_route('settings.edit', [], ['success' => 'Informasi akun dan pengaturan website berhasil diperbarui.']);
    }
}
