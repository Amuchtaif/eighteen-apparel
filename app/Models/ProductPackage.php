<?php

namespace App\Models;

use Core\Model;

class ProductPackage extends Model
{
    protected static string $table = 'product_packages';
    protected static array $fillable = [
        'code', 'name', 'description',
        'half_print_price', 'full_print_price',
        'allow_embroidery_logo', 'allow_rubber_logo',
        'allow_collar_options', 'allow_button_option',
        'is_active',
    ];
    protected static array $casts = [
        'half_print_price' => 'float',
        'full_print_price' => 'float',
        'allow_embroidery_logo' => 'boolean',
        'allow_rubber_logo' => 'boolean',
        'allow_collar_options' => 'boolean',
        'allow_button_option' => 'boolean',
        'is_active' => 'boolean',
    ];
}
