<?php

namespace App\Models;

use Core\Database;
use Core\Model;

class OrderItem extends Model
{
    protected static string $table = 'order_items';
    protected static array $fillable = [
        'order_id', 'product_package_id', 'package_code', 'package_name',
        'print_type', 'material_type', 'material_name', 'logo_type',
        'collar_type', 'has_button', 'pattern_process', 'quantity',
        'base_price', 'material_fee', 'logo_fee', 'collar_fee', 'button_fee',
        'unit_price', 'subtotal', 'spec_notes',
    ];
    protected static array $casts = [
        'has_button' => 'boolean',
        'quantity' => 'integer',
        'base_price' => 'float',
        'material_fee' => 'float',
        'logo_fee' => 'float',
        'collar_fee' => 'float',
        'button_fee' => 'float',
        'unit_price' => 'float',
        'subtotal' => 'float',
    ];

    public function sizes(): array
    {
        return Database::fetchAll(
            'SELECT * FROM order_item_sizes WHERE order_item_id = ? ORDER BY id ASC',
            [$this->id]
        );
    }
}
