<?php

namespace App\Models;

use Core\Model;

class Material extends Model
{
    protected static string $table = 'materials';
    protected static array $fillable = ['name', 'description'];
}
