<?php

namespace App\Models;

use Core\Model;

class Notification extends Model
{
    protected static string $table = 'notifications';
    protected static bool $hasUpdatedAt = false;
    protected static array $fillable = ['user_id', 'title', 'message', 'type', 'link', 'is_read'];
    protected static array $casts = ['is_read' => 'boolean'];
}
