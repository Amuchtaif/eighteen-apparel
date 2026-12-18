<?php

namespace App\Models;

use Core\Model;

class WorkShift extends Model
{
    protected static string $table = 'work_shifts';
    protected static array $fillable = [
        'name', 'start_time', 'end_time', 'late_tolerance_minutes', 'is_active',
    ];
    protected static array $casts = [
        'late_tolerance_minutes' => 'integer',
        'is_active' => 'boolean',
    ];

    public function employeesCount(): int
    {
        return Employee::countWhere('work_shift_id = ?', [$this->id]);
    }
}
