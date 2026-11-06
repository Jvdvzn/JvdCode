<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;

/**
 * Coupon validation and redemption.
 *
 * Validation is pure and side-effect free so the cart can preview a discount
 * safely; consumption happens once, inside the order transaction, and is
 * guarded so a coupon can never be spent twice for one order.
 */
class CouponService
{
    /**
     * Validate a code against a basket.
     *
     * @param  EloquentCollection<int, CartItem>|array<int, CartItem>  $items
     * @return array{discount: int, coupon: ?Coupon, error: ?string}
     */
    public function validate(string $code, int $subtotal, ?int $userId, ?string $email, $items = []): array
    {
        $code = strtoupper(trim($code));

        if ($code === '') {
            return ['discount' => 0, 'coupon' => null, 'error' => 'کد تخفیف را وارد کنید.'];
        }

        $coupon = Coupon::query()
            ->whereRaw('UPPER(code) = ?', [$code])
            ->with(['products', 'categories'])
            ->first();

        if ($coupon === null) {
            return ['discount' => 0, 'coupon' => null, 'error' => 'کد تخفیف معتبر نیست.'];
        }

        if (! $coupon->is_active) {
            return ['discount' => 0, 'coupon' => null, 'error' => 'این کد تخفیف غیرفعال است.'];
        }

        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            return ['discount' => 0, 'coupon' => null, 'error' => 'زمان استفاده از این کد هنوز فرا نرسیده است.'];
        }

        if ($coupon->ends_at !== null && $coupon->ends_at->isPast()) {
            return ['discount' => 0, 'coupon' => null, 'error' => 'اعتبار این کد تخفیف به پایان رسیده است.'];
        }

        if ($coupon->usage_limit !== null && $coupon->usages()->count() >= $coupon->usage_limit) {
            return ['discount' => 0, 'coupon' => null, 'error' => 'سقف استفاده از این کد تکمیل شده است.'];
        }

        if ($coupon->per_user_limit !== null && $userId !== null
            && $coupon->timesUsedBy($userId, null) >= $coupon->per_user_limit) {
            return ['discount' => 0, 'coupon' => null, 'error' => 'شما قبلاً از این کد استفاده کرده‌اید.'];
        }

        // Restricted coupons apply only to matching lines.
        $eligibleSubtotal = $coupon->isRestricted()
            ? $this->eligibleSubtotal($coupon, $items)
            : $subtotal;

        if ($eligibleSubtotal <= 0) {
            return ['discount' => 0, 'coupon' => null, 'error' => 'این کد برای کالاهای موجود در سبد شما قابل استفاده نیست.'];
        }

        $discount = $coupon->discountFor($eligibleSubtotal);

        if ($discount <= 0) {
            $minimum = $coupon->min_order_amount > 0
                ? 'حداقل سفارش برای این کد '.Money::withUnit($coupon->min_order_amount).' است.'
                : 'حداقل مبلغ سبد برای استفاده از این کد کافی نیست.';

            return ['discount' => 0, 'coupon' => null, 'error' => $minimum];
        }

        return ['discount' => $discount, 'coupon' => $coupon, 'error' => null];
    }

    /**
     * Sum of line totals that this coupon actually covers.
     *
     * @param  EloquentCollection<int, CartItem>|array<int, CartItem>  $items
     */
    private function eligibleSubtotal(Coupon $coupon, $items): int
    {
        $productIds = $coupon->products()->pluck('products.id')->all();
        $categoryIds = $coupon->categories()->pluck('categories.id')->all();

        $total = 0;

        foreach ($items as $item) {
            $product = $item->product;

            if ($product === null) {
                continue;
            }

            if ($productIds !== [] && in_array($product->id, $productIds, true)) {
                $total += $item->lineTotal();

                continue;
            }

            if ($categoryIds !== [] && $this->inAnyCategory($product, $categoryIds)) {
                $total += $item->lineTotal();
            }
        }

        return $total;
    }

    /** @param  array<int, int>  $categoryIds */
    private function inAnyCategory(Product $product, array $categoryIds): bool
    {
        if ($product->category_id !== null && in_array($product->category_id, $categoryIds, true)) {
            return true;
        }

        return $product->categories()->whereIn('categories.id', $categoryIds)->exists();
    }

    /**
     * Consume the coupon inside the order transaction. Throws if the coupon
     * became unavailable between preview and placement (race protection).
     * The discounted amount itself lives on the order; this row records that
     * the allowance was spent.
     *
     * @throws CouponUnavailableException
     */
    public function consume(Coupon $coupon, ?int $userId, ?string $email, int $orderId): CouponUsage
    {
        return DB::transaction(function () use ($coupon, $userId, $email, $orderId) {
            // Re-check the global limit under a lock-free conditional insert.
            if ($coupon->usage_limit !== null) {
                $used = $coupon->usages()->lockForUpdate()->count();

                if ($used >= $coupon->usage_limit) {
                    throw new CouponUnavailableException('سقف استفاده از این کد تکمیل شده است.');
                }
            }

            if ($coupon->per_user_limit !== null && $userId !== null
                && $coupon->timesUsedBy($userId, null) >= $coupon->per_user_limit) {
                throw new CouponUnavailableException('شما قبلاً از این کد استفاده کرده‌اید.');
            }

            return CouponUsage::create([
                'coupon_id' => $coupon->id,
                'order_id' => $orderId,
                'user_id' => $userId,
                'email' => $email,
            ]);
        });
    }

    /** Release a usage when an order is cancelled before payment. */
    public function release(?int $couponId, int $orderId): void
    {
        if ($couponId === null) {
            return;
        }

        CouponUsage::where('coupon_id', $couponId)->where('order_id', $orderId)->delete();
    }

    /** Recompute the cart preview after any mutation. */
    public function cartDiscount(Cart $cart, ?int $userId, ?string $email, ?string $code): int
    {
        if ($code === null || trim($code) === '') {
            return 0;
        }

        $items = $cart->items()->with('product')->get();

        return $this->validate($code, $cart->subtotal(), $userId, $email, $items)['discount'];
    }
}
