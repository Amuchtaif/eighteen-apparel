<?php

namespace App\Models;

use Core\Model;

class AuditLog extends Model
{
    protected static string $table = 'audit_logs';
    protected static bool $hasUpdatedAt = false;
    protected static array $fillable = [
        'actor_user_id', 'action', 'resource_type', 'resource_id',
        'before_values', 'after_values', 'reason', 'request_id',
        'ip_address', 'user_agent',
    ];

    public function actor(): ?User
    {
        return $this->actor_user_id ? User::find($this->actor_user_id) : null;
    }
}
