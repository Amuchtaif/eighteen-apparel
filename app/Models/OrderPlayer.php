<?php

namespace App\Models;

use Core\Model;

class OrderPlayer extends Model
{
    protected static string $table = 'order_players';
    protected static array $fillable = ['order_id', 'player_name', 'player_number', 'size', 'notes'];
}
