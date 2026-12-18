<?php

namespace App\Models;

use Core\Model;

class Office extends Model
{
    protected static string $table = 'offices';
    protected static array $fillable = [
        'name', 'address', 'latitude', 'longitude', 'radius_meter', 'is_active',
    ];
    protected static array $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'radius_meter' => 'integer',
        'is_active' => 'boolean',
    ];

    public function employeesCount(): int
    {
        return Employee::countWhere('office_id = ?', [$this->id]);
    }
}
