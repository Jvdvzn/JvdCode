<?php

namespace Database\Seeders;

use App\Models\StoreSetting;
use Illuminate\Database\Seeder;

/**
 * Baseline store settings.
 *
 * Every value here was verified against AK Optic's public Instagram profile
 * (https://www.instagram.com/ak._optic/). Fields the owner has not published —
 * phone, email, opening hours, a map link — are deliberately left out rather
 * than invented; they are filled in through the admin settings screen once
 * confirmed.
 *
 * Secrets (gateway credentials, SMS keys) never live in this table.
 */
class StoreSettingsSeeder extends Seeder
{
    /** Only public, verifiable store identity — no invented contact details. */
    private const IDENTITY = [
        'store_name' => 'AK Optic',
        'store_name_fa' => 'ای‌کی اوپتیک',
        'tagline' => 'انتخابی برای خاص‌پسندها 🖤',
        'instagram_handle' => 'ak._optic',
        'instagram_url' => 'https://www.instagram.com/ak._optic/',
        'address' => 'میدان امام، خیابان ۲۲ بهمن، روبه‌روی بانک اقتصاد نوین، شاهرود، سمنان',
        'province' => 'سمنان',
        'city' => 'شاهرود',
        // Services stated in the profile bio.
        'service_frame_consultation' => '1',
        'service_nationwide_shipping' => '1',
        'currency' => 'تومان',
        'currency_code' => 'IRT',
        'locale' => 'fa',
        'timezone' => 'Asia/Tehran',
    ];

    /** Commercial defaults the owner can change from the admin panel. */
    private const COMMERCIAL = [
        'shipping_free_threshold' => '5000000',
        // Keyed by method slug: the admin settings form and ShippingService both
        // read this shape, so the stored JSON must match it exactly.
        'shipping_methods' => [
            'post' => ['label' => 'پست پیشتاز', 'fee' => 350000, 'eta' => '۲ تا ۴ روز کاری', 'enabled' => true],
            'express' => ['label' => 'پیک', 'fee' => 550000, 'eta' => 'همان روز', 'enabled' => true],
            'pickup' => ['label' => 'دریافت حضوری از شعبه', 'fee' => 0, 'eta' => 'آماده‌سازی در ۲ ساعت کاری', 'enabled' => true],
        ],
        'low_stock_threshold' => '5',
        // Opt-in flags only; no marketing claims are made anywhere in the UI.
        'allow_guest_checkout' => '1',
        'require_phone_verification' => '0',
        'enable_reviews' => '1',
        'review_moderation' => '1',
        'newsletter_enabled' => '1',
    ];

    public function run(): void
    {
        foreach (self::IDENTITY as $key => $value) {
            StoreSetting::updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value, 'type' => 'string'],
            );
        }

        foreach (self::COMMERCIAL as $key => $value) {
            $isJson = is_array($value);

            StoreSetting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $isJson
                        ? json_encode($value, JSON_UNESCAPED_UNICODE)
                        : (string) $value,
                    'type' => $isJson ? 'json' : 'string',
                ],
            );
        }
    }
}
