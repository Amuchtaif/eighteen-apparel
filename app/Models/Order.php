<?php

namespace App\Models;

use Core\Database;
use Core\DateTimeHelper;
use Core\Model;

class Order extends Model
{
    protected static string $table = 'orders';
    protected static bool $softDeletes = true;
    protected static array $fillable = [
        'kode_order', 'customer_id', 'nama_team', 'bahan',
        'tanggal_masuk', 'deadline', 'package_id', 'qty_esti', 'qty_tink',
        'total_tagihan', 'dp', 'sisa_tagihan', 'status_pembayaran',
        'status_produksi', 'catatan', 'source', 'jenis_apparel',
        'target_penggunaan', 'budget_perkiraan',
    ];
    protected static array $casts = [
        'tanggal_masuk' => 'date',
        'deadline' => 'date',
        'target_penggunaan' => 'date',
        'total_tagihan' => 'float',
        'dp' => 'float',
        'sisa_tagihan' => 'float',
        'qty_esti' => 'integer',
        'qty_tink' => 'integer',
    ];

    protected function beforeSave(array &$data): void
    {
        // Only auto-recalculate from DP when creating or when financial fields are modified without explicit sisa_tagihan
        $isNew = !isset($this->attributes['id']);
        $financialChanged = array_key_exists('total_tagihan', $data) || array_key_exists('dp', $data);
        if (!$isNew && (!$financialChanged || array_key_exists('sisa_tagihan', $data))) {
            return;
        }

        $total = (float) ($data['total_tagihan'] ?? $this->attributes['total_tagihan'] ?? 0);
        $dp    = (float) ($data['dp'] ?? $this->attributes['dp'] ?? 0);
        $sisa  = max(0.00, $total - $dp);

        $data['sisa_tagihan'] = $sisa;
        if ($dp <= 0) {
            $data['status_pembayaran'] = 'Belum DP';
        } elseif ($total > 0 && $sisa <= 0) {
            $data['status_pembayaran'] = 'Lunas';
        } else {
            $data['status_pembayaran'] = 'DP';
        }
    }

    public function toArray(): array
    {
        $arr = parent::toArray();
        $arr['order_number'] = $this->kode_order;
        return $arr;
    }

    // Dynamic accessors matching original Laravel model
    public function getOrderNumberAttribute(): ?string { return $this->attributes['kode_order'] ?? null; }
    public function getOrderDateAttribute(): ?DateTimeHelper { return $this->tanggal_masuk; }
    public function getNotesAttribute(): ?string { return $this->attributes['catatan'] ?? null; }
    public function getGrandTotalAttribute(): float { return (float) ($this->attributes['total_tagihan'] ?? 0); }
    public function getStatusAttribute(): string { return (string) ($this->attributes['status_produksi'] ?? 'Antrian'); }

    public function getSisaHariAttribute(): ?int
    {
        if (!$this->deadline) {
            return null;
        }
        $today = DateTimeHelper::today();
        $deadline = $this->deadline->startOfDay();
        return $today->diffInDays($deadline, false);
    }

    public function getSisaHariTextAttribute(): string
    {
        $sisa = $this->sisa_hari;
        if ($sisa === null) {
            return '-';
        }
        if ($sisa < 0) {
            return 'Terlambat ' . abs($sisa) . ' Hari';
        }
        if ($sisa === 0) {
            return 'Hari Ini';
        }
        if ($sisa === 1) {
            return 'Besok';
        }
        return $sisa . ' Hari Lagi';
    }

    public function getDeadlineColorAttribute(): string
    {
        $sisa = $this->sisa_hari;
        if ($sisa === null) {
            return 'green';
        }
        if ($sisa < 0) {
            return 'red';
        }
        if ($sisa <= 3) {
            return 'yellow';
        }
        return 'green';
    }

    // Relationships
    public function customer(): ?Customer
    {
        return $this->customer_id ? Customer::find($this->customer_id) : null;
    }

    public function package(): ?Package
    {
        return $this->package_id ? Package::find($this->package_id) : null;
    }

    public function players(): array
    {
        return OrderPlayer::where('order_id', $this->id);
    }

    public function designFiles(): array
    {
        $rows = Database::fetchAll('SELECT * FROM design_files WHERE order_id = ? ORDER BY id DESC', [$this->id]);
        return DesignFile::hydrateMany($rows);
    }

    public function invoices(): array
    {
        return Invoice::where('order_id', $this->id);
    }

    public function productionLogs(): array
    {
        $rows = Database::fetchAll('SELECT * FROM production_logs WHERE order_id = ? ORDER BY started_at DESC, id DESC', [$this->id]);
        return ProductionLog::hydrateMany($rows);
    }

    public function attachments(): array
    {
        return OrderAttachment::where('order_id', $this->id);
    }
}
