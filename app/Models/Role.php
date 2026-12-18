<?php

namespace App\Models;

use Core\Model;

class Role extends Model
{
    protected static string $table = 'roles';
    protected static array $fillable = ['name', 'description', 'is_active'];
    protected static array $casts = ['is_active' => 'boolean'];

    public function usersCount(): int
    {
        return User::countWhere('role_id = ?', [$this->id]);
    }
}
