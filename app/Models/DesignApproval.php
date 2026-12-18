<?php

namespace App\Models;

use Core\Model;

class DesignApproval extends Model
{
    protected static string $table = 'design_approvals';
    protected static array $fillable = ['order_id', 'design_file_id', 'approved_by', 'approved_at', 'notes', 'status'];
    protected static array $casts = ['approved_at' => 'datetime'];
}
