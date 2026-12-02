<?php

namespace App\Support;

use App\Models\StoreSetting;

/**
 * One place that resolves the store's public contact details.
 *
 * The admin settings screen writes `store_*` keys while the original seeders
 * used shorter names (`phone`, `address`, `tagline`, `instagram_url`). Reading
 * both keeps existing installs working; nothing is invented when a value is
 * missing — the callers simply omit it.
 */
class StoreContact
{
    public static function name(): string
    {
        return static::first('store_name') ?? (string) config('app.name');
    }

    public static function tagline(): ?string
    {
        return static::first('store_tagline', 'tagline');
    }

    public static function phone(): ?string
    {
        return static::first('store_phone', 'phone');
    }

    public static function email(): ?string
    {
        return static::first('store_email', 'email');
    }

    public static function address(): ?string
    {
        return static::first('store_address', 'address');
    }

    public static function instagram(): ?string
    {
        return static::first('store_instagram', 'instagram_url');
    }

    public static function whatsapp(): ?string
    {
        return static::first('store_whatsapp', 'whatsapp');
    }

    public static function city(): ?string
    {
        return static::first('city');
    }

    public static function province(): ?string
    {
        return static::first('province');
    }

    /** @return array<int, array{label: string, value: string}> */
    public static function channels(): array
    {
        return array_values(array_filter([
            static::phone() !== null ? ['label' => 'تلفن', 'value' => (string) static::phone()] : null,
            static::email() !== null ? ['label' => 'ایمیل', 'value' => (string) static::email()] : null,
            static::address() !== null ? ['label' => 'نشانی', 'value' => (string) static::address()] : null,
            static::instagram() !== null ? ['label' => 'اینستاگرام', 'value' => (string) static::instagram()] : null,
            static::whatsapp() !== null ? ['label' => 'واتساپ', 'value' => (string) static::whatsapp()] : null,
        ]));
    }

    private static function first(string ...$keys): ?string
    {
        foreach ($keys as $key) {
            $value = StoreSetting::get($key);

            if (filled($value)) {
                return (string) $value;
            }
        }

        return null;
    }
}
