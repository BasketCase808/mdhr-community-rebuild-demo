<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever("setting:{$key}", function () use ($key, $default) {
            $row = static::query()->where('key', $key)->first();
            if (! $row) {
                return $default;
            }

            $value = $row->value;
            $decoded = json_decode($value, true);

            return json_last_error() === JSON_ERROR_NONE && is_string($value) && ($value === 'true' || $value === 'false' || str_starts_with(ltrim($value), '[') || str_starts_with(ltrim($value), '{') || is_numeric($value))
                ? $decoded
                : $value;
        });
    }

    public static function put(string $key, mixed $value, string $group = 'general'): void
    {
        $stored = is_scalar($value) || $value === null ? $value : json_encode($value);

        static::updateOrCreate(['key' => $key], ['value' => $stored, 'group' => $group]);
        Cache::forget("setting:{$key}");
    }

    public static function group(string $group): array
    {
        return static::query()->where('group', $group)->pluck('value', 'key')->all();
    }
}
