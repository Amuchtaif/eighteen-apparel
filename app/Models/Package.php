<?php

namespace App\Models;

use Core\Model;

class Package extends Model
{
    protected static string $table = 'packages';
    protected static array $fillable = ['name', 'description', 'is_active'];
    protected static array $casts = ['is_active' => 'boolean'];

    public function ordersCount(): int
    {
        return Order::countWhere('package_id = ?', [$this->id]);
    }
}
