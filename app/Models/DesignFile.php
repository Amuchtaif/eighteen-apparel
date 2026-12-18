<?php

namespace App\Models;

use Core\Model;

class DesignFile extends Model
{
    protected static string $table = 'design_files';
    protected static bool $hasUpdatedAt = false;
    protected static array $fillable = ['order_id', 'file_name', 'file_path', 'version', 'notes', 'uploaded_by'];
    protected static array $casts = ['created_at' => 'datetime'];

    public function uploader(): ?User
    {
        return $this->uploaded_by ? User::find($this->uploaded_by) : null;
    }
}
