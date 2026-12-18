<?php

namespace App\Models;

use Core\Model;

class ActivityLog extends Model
{
    protected static string $table = 'activity_logs';
    protected static bool $hasUpdatedAt = false;
    protected static array $fillable = ['user_id', 'module', 'action', 'description', 'ip_address'];
}
