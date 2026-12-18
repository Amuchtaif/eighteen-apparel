<?php

namespace App\Services;

use App\Models\User;

class RoleRedirectService
{
    public function getDashboardRoute(User $user): string
    {
        $adminRoles = config('roles.admin_roles', ['Owner', 'Super Admin']);
        if ($user->role && in_array($user->role->name, $adminRoles, true)) {
            return route('dashboard');
        }
        return route('employee.dashboard');
    }

    public function isAdminRole(User $user): bool
    {
        $adminRoles = config('roles.admin_roles', ['Owner', 'Super Admin']);
        return $user->role && in_array($user->role->name, $adminRoles, true);
    }
}
