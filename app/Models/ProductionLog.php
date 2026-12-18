<?php

namespace App\Models;

use Core\Model;

class ProductionLog extends Model
{
    protected static string $table = 'production_logs';
    protected static bool $hasUpdatedAt = false;
    protected static array $fillable = ['order_id', 'stage_id', 'updated_by', 'notes', 'started_at', 'completed_at'];
    protected static array $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function stage(): ?ProductionStage
    {
        return $this->stage_id ? ProductionStage::find($this->stage_id) : null;
    }

    public function updater(): ?User
    {
        return $this->updated_by ? User::find($this->updated_by) : null;
    }
}
