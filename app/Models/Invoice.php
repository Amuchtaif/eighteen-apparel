<?php

namespace App\Models;

use Core\Database;
use Core\Model;

class Invoice extends Model
{
    protected static string $table = 'invoices';
    protected static array $fillable = [
        'order_id', 'invoice_number', 'invoice_date', 'due_date', 'total_amount', 'status',
    ];
    protected static array $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'total_amount' => 'float',
    ];

    public function order(): ?Order
    {
        return $this->order_id ? Order::find($this->order_id) : null;
    }

    public function payments(): array
    {
        $rows = Database::fetchAll('SELECT * FROM payments WHERE invoice_id = ? ORDER BY id DESC', [$this->id]);
        return Payment::hydrateMany($rows);
    }

    public function totalPaid(): float
    {
        return (float) Database::fetchColumn('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ?', [$this->id]);
    }
}
