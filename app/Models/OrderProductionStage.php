<?php

namespace App\Models;

use Core\Model;

class OrderProductionStage extends Model
{
    protected static string $table = 'order_production_stages';
    protected static array $fillable = [
        'order_id', 'stage_id', 'stage_code', 'stage_name', 'sequence',
        'status', 'assigned_to', 'executed_by', 'verified_by',
        'pattern_process', 'work_notes', 'revision_notes', 'evidence_file',
        'override_reason', 'started_at', 'submitted_at', 'verified_at', 'version',
    ];
    protected static array $casts = [
        'sequence' => 'integer',
        'version' => 'integer',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function assignedUser(): ?User
    {
        return $this->assigned_to ? User::find($this->assigned_to) : null;
    }

    public function executor(): ?User
    {
        return $this->executed_by ? User::find($this->executed_by) : null;
    }

    public function verifier(): ?User
    {
        return $this->verified_by ? User::find($this->verified_by) : null;
    }

    public function stage(): ?ProductionStage
    {
        return $this->stage_id ? ProductionStage::find($this->stage_id) : null;
    }
}
