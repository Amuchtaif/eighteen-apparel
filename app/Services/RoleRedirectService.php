<?php

namespace App\Services;

use App\Models\User;

class RoleRedirectService
{
    public function getDashboardRoute(User $user): string
    {
        if ($user->isSuperAdmin() || $user->isFullAccess() || $user->hasRole(['Owner'])) {
            return route('dashboard');
        }
        if ($user->canAccessAdminPanel()) {
            if ($user->can('production.view')) {
                return route('production.monitoring');
            }
            if ($user->can('orders.view')) {
                return route('orders.index');
            }
            return route('dashboard');
        }
        return route('employee.dashboard');
    }

    public function isAdminRole(User $user): bool
    {
        return $user->canAccessAdminPanel();
    }
}
