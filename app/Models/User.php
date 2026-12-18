<?php

namespace App\Models;

use Core\Model;

class User extends Model
{
    protected static string $table = 'users';
    protected static bool $softDeletes = true;
    protected static array $fillable = [
        'role_id', 'name', 'email', 'phone', 'password', 'is_active', 'last_login_at',
    ];
    protected static array $hidden = ['password', 'remember_token'];
    protected static array $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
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
        $roleName = $this->role?->name;
        if (is_array($roles)) {
            return in_array($roleName, $roles, true);
        }
        return $roleName === $roles;
    }
}
