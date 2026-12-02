<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Runtime configuration for the Smart AI Assistant.
 *
 * The assistant is an independent module: it talks to any OpenAI-compatible
 * chat-completions endpoint and is grounded with the store's own catalogue.
 * Secret values (the API key) are encrypted at rest and never included in any
 * payload sent to the browser.
 */
class AssistantSetting extends Model
{
    protected $fillable = ['key', 'value', 'type'];

    /** Cached snapshot so the admin console does not hit the database per field. */
    public const CACHE_KEY = 'assistant_settings.all';

    /** @return array<string, bool|int|string|null> */
    public static function defaults(): array
    {
        return [
            'enabled' => false,
            'base_url' => 'https://api.z.ai/api/paas/v4',
            'model' => 'glm-4.6',
            'api_key' => null,
            'system_prompt' => '',
            'extra_facts' => '',
            'handoff_token' => '[[HANDOFF]]',

            // Public homepage widget (separate switch from the admin console).
            'public_enabled' => false,
            'widget_title' => 'دستیار خرید',
            'welcome_message' => 'سلام! من دستیار فروشگاه هستم. درباره انتخاب فریم، لنز یا سفارش بپرسید.',
            'widget_color' => '#101010',
            'widget_position' => 'right',
            'widget_avatar' => '',
        ];
    }

    /** Values that must be encrypted at rest. */
    public static function secretKeys(): array
    {
        return ['api_key'];
    }

    /** @return array<string, array{value: ?string, type: string}> */
    protected static function snapshot(): array
    {
        return Cache::remember(static::CACHE_KEY, now()->addHour(), function () {
            return static::query()
                ->get(['key', 'value', 'type'])
                ->keyBy('key')
                ->map(fn (self $row) => ['value' => $row->value, 'type' => $row->type])
                ->all();
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::snapshot()[$key] ?? null;

        if ($row === null) {
            return static::defaults()[$key] ?? $default;
        }

        return static::cast($row['type'], $row['value'], $default);
    }

    public static function set(string $key, mixed $value): void
    {
        $type = in_array($key, static::secretKeys(), true) ? 'encrypted' : static::inferType($value);

        if ($type === 'json') {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        if ($type === 'encrypted') {
            $value = filled($value) ? Crypt::encryptString((string) $value) : null;
        }

        static::updateOrCreate(['key' => $key], [
            'value' => $value === null ? null : (string) $value,
            'type' => $type,
        ]);

        Cache::forget(static::CACHE_KEY);
    }

    /** @param  array<string, mixed>  $values */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            static::set($key, $value);
        }
    }

    public static function forget(string $key): void
    {
        static::query()->where('key', $key)->delete();
        Cache::forget(static::CACHE_KEY);
    }

    private static function inferType(mixed $value): string
    {
        return match (true) {
            is_bool($value) => 'bool',
            is_int($value) => 'int',
            is_array($value) => 'json',
            default => 'string',
        };
    }

    private static function cast(string $type, ?string $value, mixed $default): mixed
    {
        if ($value === null) {
            return $default;
        }

        return match ($type) {
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'int' => (int) $value,
            'json' => json_decode((string) $value, true) ?? [],
            'encrypted' => static::decrypt($value),
            default => $value,
        };
    }

    private static function decrypt(string $value): ?string
    {
        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            // A rotated APP_KEY must not take the whole module down.
            return null;
        }
    }
}
