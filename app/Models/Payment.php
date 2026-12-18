<?php

namespace App\Models;

use Core\Model;

class Payment extends Model
{
    protected static string $table = 'payments';
    protected static array $fillable = [
        'invoice_id', 'payment_date', 'amount', 'payment_method',
        'reference_number', 'proof_file', 'notes',
    ];
    protected static array $casts = [
        'payment_date' => 'date',
        'amount' => 'float',
    ];

    public function invoice(): ?Invoice
    {
        return $this->invoice_id ? Invoice::find($this->invoice_id) : null;
    }
}
