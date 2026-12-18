<?php

namespace App\Models;

use Core\Model;

class Setting extends Model
{
    protected static string $table = 'settings';
    protected static array $fillable = ['key', 'value'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = self::firstWhere('key', $key);
        return $setting ? $setting->value : $default;
    }

    public static function setValue(string $key, mixed $value): self
    {
        $setting = self::firstWhere('key', $key);
        if ($setting) {
            $setting->update(['value' => $value]);
            return $setting;
        }
        return self::create(['key' => $key, 'value' => $value]);
    }
}
