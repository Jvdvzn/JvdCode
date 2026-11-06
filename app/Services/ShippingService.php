<?php

namespace App\Services;

use App\Models\StoreSetting;
use App\Support\Money;

/**
 * Shipping rates.
 *
 * Rates are owner-configurable through store settings so no delivery price is
 * hard-coded into the application. Settings fall back to sensible defaults on
 * a fresh install; the admin panel edits them.
 */
class ShippingService
{
    /** Setting keys, all stored as JSON. */
    public const SETTING_METHODS = 'shipping_methods';

    public const SETTING_FREE_THRESHOLD = 'shipping_free_threshold';

    /** @return array<string, array{label: string, fee: int, eta: ?string}> */
    public function methods(): array
    {
        $stored = StoreSetting::get(self::SETTING_METHODS);

        $methods = is_array($stored) ? $stored : $this->defaults();

        // Only expose methods the owner has enabled.
        return array_filter(
            $methods,
            fn (array $method) => (bool) ($method['enabled'] ?? true) && ($method['fee'] ?? 0) >= 0,
        );
    }

    public function freeThreshold(): int
    {
        return max(0, (int) StoreSetting::get(self::SETTING_FREE_THRESHOLD, 5_000_000));
    }

    /**
     * Fee for a method on a given subtotal, applying the free-shipping
     * threshold. Returns 0 for unknown methods so a tampered value cannot
     * produce an arbitrary charge — the caller validates separately.
     */
    public function feeFor(string $method, int $subtotal): int
    {
        $methods = $this->methods();

        if (! isset($methods[$method])) {
            return 0;
        }

        $fee = (int) $methods[$method]['fee'];

        if ($subtotal >= $this->freeThreshold()) {
            return 0;
        }

        return $fee;
    }

    public function isValidMethod(string $method): bool
    {
        return isset($this->methods()[$method]);
    }

    /** Label for an order line, for display in history and invoices. */
    public function label(string $method): ?string
    {
        return $this->methods()[$method]['label'] ?? null;
    }

    /**
     * Resolve the fee, throwing when the method is unknown so checkout can
     * reject tampered input rather than silently charging 0.
     *
     * @throws CheckoutException
     */
    public function resolveFee(string $method, int $subtotal): int
    {
        if (! $this->isValidMethod($method)) {
            throw new CheckoutException('روش ارسال انتخاب‌شده معتبر نیست.');
        }

        return $this->feeFor($method, $subtotal);
    }

    /** @return array<string, array{label: string, fee: int, eta: ?string, enabled: bool}> */
    private function defaults(): array
    {
        return [
            'post' => [
                'label' => 'پست پیشتاز',
                'fee' => 350_000,
                'eta' => '۲ تا ۴ روز کاری',
                'enabled' => true,
            ],
            'express' => [
                'label' => 'پیک تهران',
                'fee' => 550_000,
                'eta' => 'همان روز',
                'enabled' => true,
            ],
            'pickup' => [
                'label' => 'دریافت حضوری از شعبه',
                'fee' => 0,
                'eta' => 'آماده‌سازی در ۲ ساعت کاری',
                'enabled' => true,
            ],
        ];
    }

    /** Convenience for the checkout summary line. */
    public static function describe(int $fee): string
    {
        return $fee === 0 ? 'رایگان' : Money::withUnit($fee);
    }
}
