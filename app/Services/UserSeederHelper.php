<?php

namespace App\Services;

use App\Models\User;

class UserSeederHelper
{
    public static function getFirstAdminId(): int
    {
        $first = User::first();
        return $first ? (int) $first->id : 1;
    }
}
