<?php

namespace App\Models;

use Core\Model;

class CustomerHistory extends Model
{
    protected static string $table = 'customer_histories';
    protected static bool $hasUpdatedAt = false;
    protected static array $fillable = ['customer_id', 'user_id', 'activity', 'notes'];
}
