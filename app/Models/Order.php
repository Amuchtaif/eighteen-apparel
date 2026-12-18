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
        'kode_order', 'customer_id', 'customer_snapshot', 'nama_team', 'bahan',
        'tanggal_masuk', 'deadline', 'package_id', 'qty_esti', 'qty_tink',
        'subtotal_items', 'discount_amount', 'additional_fee',
        'total_tagihan', 'dp', 'sisa_tagihan', 'status_pembayaran',
        'status_produksi', 'catatan', 'source', 'jenis_apparel',
        'target_penggunaan', 'budget_perkiraan', 'created_by', 'updated_by',
    ];
    protected static array $casts = [
        'tanggal_masuk' => 'date',
        'deadline' => 'date',
        'target_penggunaan' => 'date',
        'subtotal_items' => 'float',
        'discount_amount' => 'float',
        'additional_fee' => 'float',
        'total_tagihan' => 'float',
        'dp' => 'float',
        'sisa_tagihan' => 'float',
        'qty_esti' => 'integer',
        'qty_tink' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    protected function beforeSave(array &$data): void
    {
        if (array_key_exists('customer_snapshot', $data) && is_array($data['customer_snapshot'])) {
            $data['customer_snapshot'] = json_encode($data['customer_snapshot'], JSON_UNESCAPED_UNICODE);
        }

        // Only auto-recalculate from DP when creating or when financial fields are modified without explicit sisa_tagihan
        $isNew = !isset($this->attributes['id']);
        $financialChanged = array_key_exists('total_tagihan', $data) || array_key_exists('dp', $data);
        if (!$isNew && (!$financialChanged || array_key_exists('sisa_tagihan', $data))) {
            return;
        }
        if ($isNew && array_key_exists('sisa_tagihan', $data) && array_key_exists('status_pembayaran', $data)) {
            return;
        }

        $total = round((float) ($data['total_tagihan'] ?? $this->attributes['total_tagihan'] ?? 0), 2);
        $dp    = round((float) ($data['dp'] ?? $this->attributes['dp'] ?? 0), 2);
        $sisa  = max(0.00, round($total - $dp, 2));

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
        $arr['customer_snapshot'] = $this->customer_snapshot;
        return $arr;
    }

    public function getCustomerSnapshotAttribute(): ?array
    {
        $raw = $this->attributes['customer_snapshot'] ?? null;
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_array($raw)) {
            return $raw;
        }
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : null;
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

    public function items(): array
    {
        $rows = Database::fetchAll('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC', [$this->id]);
        return OrderItem::hydrateMany($rows);
    }

    public function productionStages(): array
    {
        $rows = Database::fetchAll('SELECT * FROM order_production_stages WHERE order_id = ? ORDER BY sequence ASC, id ASC', [$this->id]);
        return OrderProductionStage::hydrateMany($rows);
    }

    public function deliveryRecord(): ?DeliveryRecord
    {
        $row = Database::fetch('SELECT * FROM delivery_records WHERE order_id = ? LIMIT 1', [$this->id]);
        return $row ? DeliveryRecord::hydrate($row) : null;
    }

    public function creator(): ?User
    {
        return $this->created_by ? User::find($this->created_by) : null;
    }

    public function updater(): ?User
    {
        return $this->updated_by ? User::find($this->updated_by) : null;
    }
}
