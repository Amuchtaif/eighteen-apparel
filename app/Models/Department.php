<?php

namespace App\Models;

use Core\Model;

class Department extends Model
{
    protected static string $table = 'departments';
    protected static array $fillable = ['name', 'description', 'is_active'];
    protected static array $casts = ['is_active' => 'boolean'];

    public function employeesCount(): int
    {
        return Employee::countWhere('department_id = ?', [$this->id]);
    }
}
