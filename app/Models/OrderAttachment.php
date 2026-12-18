<?php

namespace App\Models;

use Core\Model;

class OrderAttachment extends Model
{
    protected static string $table = 'order_attachments';
    protected static array $fillable = ['order_id', 'file_name', 'file_path', 'file_type', 'file_size'];
}
