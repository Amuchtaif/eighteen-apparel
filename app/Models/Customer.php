<?php

namespace App\Models;

use Core\Model;

class Customer extends Model
{
    protected static string $table = 'customers';
    protected static bool $softDeletes = true;
    protected static array $fillable = [
        'company_name', 'contact_person', 'phone', 'email', 'address', 'city', 'notes',
    ];

    public function ordersCount(): int
    {
        return Order::countWhere('customer_id = ?', [$this->id]);
    }
}
