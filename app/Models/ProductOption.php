<?php

namespace App\Models;

use Core\Model;

class ProductOption extends Model
{
    protected static string $table = 'product_options';
    protected static array $fillable = [
        'package_code', 'option_group', 'code', 'name', 'parent_code',
        'price_delta', 'sort_order', 'is_active',
    ];
    protected static array $casts = [
        'price_delta' => 'float',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
}
