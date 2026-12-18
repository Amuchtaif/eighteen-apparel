<?php

namespace App\Models;

use Core\Model;

class ProductionStage extends Model
{
    protected static string $table = 'production_stages';
    protected static array $fillable = ['name', 'sequence'];
    protected static array $casts = ['sequence' => 'integer'];
}
