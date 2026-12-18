<?php

namespace App\Models;

use App\Services\RbacService;
use Core\Model;

class User extends Model
{
    protected static string $table = 'users';
    protected static bool $softDeletes = true;
    protected static array $fillable = [
        'role_id', 'name', 'email', 'phone', 'password', 'is_active', 'is_full_access', 'last_login_at',
    ];
    protected static array $hidden = ['password', 'remember_token'];
    protected static array $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'is_full_access' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public function role(): ?Role
    {
        if (!$this->role_id) {
            return null;
        }
        return Role::find($this->role_id);
    }

    public function employee(): ?Employee
    {
        return Employee::firstWhere('user_id', $this->id);
    }

    public function hasRole(string|array $roles): bool
    {
        $userRoles = RbacService::getUserRoleNames($this);
        if (is_array($roles)) {
            foreach ($roles as $r) {
                if (in_array($r, $userRoles, true)) {
                    return true;
                }
            }
            return false;
        }
        return in_array($roles, $userRoles, true);
    }

    public function isSuperAdmin(): bool
    {
        return RbacService::isSuperAdmin($this);
    }

    public function isFullAccess(): bool
    {
        return RbacService::isFullAccess($this);
    }

    public function can(string $permission): bool
    {
        return RbacService::can($this, $permission);
    }

    public function canAny(array $permissions): bool
    {
        return RbacService::canAny($this, $permissions);
    }

    public function canAccessAdminPanel(): bool
    {
        return RbacService::canAccessAdminPanel($this);
    }
}
