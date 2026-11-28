<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan sistem (menu Pengaturan). Nilai disimpan sebagai JSON.
 *   Setting::get('dp_min_percent', 10);
 *   Setting::put('owner_phone', '62812xxxx');
 */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('settings.all', fn () => static::query()->pluck('value', 'key')->all());

        if (! array_key_exists($key, $all) || $all[$key] === null) {
            return $default;
        }

        $decoded = json_decode($all[$key], true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $all[$key];
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => json_encode($value)]);
        Cache::forget('settings.all');
    }
}
