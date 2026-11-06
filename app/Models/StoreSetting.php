<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value store for owner-editable settings. Secrets never live here —
 * gateway credentials and SMS keys stay in environment configuration.
 */
class StoreSetting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value', 'type'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::cached();

        if (! array_key_exists($key, $all)) {
            return $default;
        }

        return static::castValue($all[$key]['type'] ?? 'string', $all[$key]['value'] ?? null, $default);
    }

    public static function set(string $key, mixed $value, string $type = 'string'): void
    {
        static::updateOrCreate(['key' => $key], [
            'value' => $value === null ? null : (string) $value,
            'type' => $type,
        ]);

        Cache::forget('store_settings.all');
    }

    /** @return array<string, array{value: ?string, type: string}> */
    public static function cached(): array
    {
        return Cache::remember('store_settings.all', now()->addHour(), function () {
            return static::query()
                ->get(['key', 'value', 'type'])
                ->keyBy('key')
                ->map(fn (self $row) => ['value' => $row->value, 'type' => $row->type])
                ->all();
        });
    }

    /**
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    public static function many(array $defaults): array
    {
        $stored = static::cached();

        $result = [];
        foreach ($defaults as $key => $default) {
            $row = $stored[$key] ?? null;
            $result[$key] = $row === null
                ? $default
                : static::castValue($row['type'] ?? 'string', $row['value'] ?? null, $default);
        }

        return $result;
    }

    protected static function castValue(string $type, ?string $value, mixed $default = null): mixed
    {
        if ($value === null) {
            return $default;
        }

        return match ($type) {
            'boolean' => in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true),
            'integer' => (int) $value,
            'json' => json_decode($value, true) ?? $default,
            default => $value,
        };
    }
}
