<?php

namespace App\Models;

use Core\Model;

class Position extends Model
{
    protected static string $table = 'positions';
    protected static array $fillable = ['name', 'description', 'is_active'];
    protected static array $casts = ['is_active' => 'boolean'];

    public function employeesCount(): int
    {
        return Employee::countWhere('position_id = ?', [$this->id]);
    }
}
