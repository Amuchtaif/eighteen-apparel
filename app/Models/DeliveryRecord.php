<?php

namespace App\Models;

use Core\Model;

class DeliveryRecord extends Model
{
    protected static string $table = 'delivery_records';
    protected static array $fillable = [
        'order_id', 'fulfillment_type', 'recipient_name', 'recipient_phone',
        'shipping_address', 'courier_name', 'shipped_at', 'tracking_number',
        'delivery_status', 'pickup_person_name', 'picked_up_at',
        'handed_over_by', 'handover_proof_file', 'notes',
    ];
    protected static array $casts = [
        'shipped_at' => 'datetime',
        'picked_up_at' => 'datetime',
    ];

    public function handedOverUser(): ?User
    {
        return $this->handed_over_by ? User::find($this->handed_over_by) : null;
    }
}
