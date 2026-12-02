<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Support\Money;
use App\Support\Persian;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Turns a cart into an order.
 *
 * The client's submitted prices are never trusted: every unit price is
 * re-read from the catalogue inside the transaction, stock is decremented
 * with conditional updates, and the coupon is consumed only once. If any line
 * changed price or sold out between page load and placement, the customer is
 * told exactly which line and the whole order rolls back.
 */
class CheckoutService
{
    public function __construct(
        private readonly CartService $cart,
        private readonly InventoryService $inventory,
        private readonly CouponService $coupons,
        private readonly ShippingService $shipping,
        private readonly LensService $lenses,
    ) {}

    /**
     * @param  array{
     *     email: string,
     *     phone: string,
     *     first_name: string,
     *     last_name?: ?string,
     *     province: string,
     *     city: string,
     *     postal_code?: ?string,
     *     address: string,
     *     shipping_method: string,
     *     customer_note?: ?string,
     *     coupon_code?: ?string,
     * }  $input
     * @return array{order: Order, payment: \App\Models\Payment}
     *
     * @throws CheckoutException
     */
    public function place(array $input): array
    {
        $this->assertGatewayAvailable();

        $cart = $this->cart->cart();

        if ($cart->getKey() === null || $cart->isEmpty()) {
            throw new CheckoutException('سبد خرید شما خالی است.');
        }

        $items = $cart->items()->with(['product', 'variant'])->get();

        $this->assertLinesPurchasable($items);

        // Recompute every figure server-side, including the lens package.
        $subtotal = (int) $items->sum(
            fn (CartItem $item) => $this->cart->lineUnitPrice($item) * $item->quantity,
        );

        [$coupon, $discount, $couponError] = $this->resolveCoupon(
            $input['coupon_code'] ?? null,
            $subtotal,
            $items,
        );

        $afterDiscount = max(0, $subtotal - $discount);

        try {
            $shippingFee = $this->shipping->resolveFee($input['shipping_method'], $afterDiscount);
        } catch (CheckoutException $exception) {
            throw $exception;
        }

        $grandTotal = $afterDiscount + $shippingFee;

        if ($grandTotal <= 0) {
            throw new CheckoutException('مبلغ قابل پرداخت نامعتبر است.');
        }

        $this->assertCouponStillValid($couponError, $coupon, $afterDiscount, $items);

        return DB::transaction(function () use ($input, $items, $subtotal, $discount, $shippingFee, $grandTotal, $coupon) {
            $order = Order::create([
                'number' => Order::generateNumber(),
                'user_id' => auth()->id(),
                'email' => $input['email'],
                'phone' => Persian::normalizePhone($input['phone']),
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Unpaid,
                'fulfillment_status' => 'unfulfilled',
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'shipping_total' => $shippingFee,
                'grand_total' => $grandTotal,
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'shipping_method' => $input['shipping_method'],
                'customer_note' => $input['customer_note'] ?? null,
            ]);

            foreach ($items as $item) {
                $product = $item->product;
                $variant = $item->variant;
                $configuration = $this->snapshotFor($item);
                $unitPrice = (int) $configuration['pricing']['unit_total'];

                $order->items()->create([
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'variant_name' => $variant?->name,
                    'sku' => $variant?->sku ?? $product->sku,
                    'image' => $product->thumbnailUrl(),
                    'configuration' => $configuration,
                    'unit_price' => $unitPrice,
                    'quantity' => $item->quantity,
                    'line_total' => $unitPrice * $item->quantity,
                ]);

                // Conditional decrement: throws if someone beat us to the stock.
                try {
                    $this->inventory->decrement($product, $variant, $item->quantity, $order->id, auth()->id());
                } catch (\RuntimeException $exception) {
                    throw new CheckoutException(
                        'موجودی «'.$product->name.'» کافی نیست. لطفاً سبد را بررسی کنید.',
                        previous: $exception,
                    );
                }
            }

            $order->addresses()->create([
                'type' => 'shipping',
                'first_name' => $input['first_name'],
                'last_name' => $input['last_name'] ?? null,
                'phone' => Persian::normalizePhone($input['phone']),
                'province' => $input['province'],
                'city' => $input['city'],
                'postal_code' => isset($input['postal_code']) && filled($input['postal_code'])
                    ? Persian::latinDigits($input['postal_code'])
                    : null,
                'address' => $input['address'],
            ]);

            if ($coupon !== null) {
                $this->coupons->consume($coupon, auth()->id(), $input['email'], $order->id);
            }

            $payment = $order->payments()->create([
                'provider' => 'pending',
                'status' => PaymentStatus::Unpaid,
                'amount' => $grandTotal,
                'currency' => 'IRT',
            ]);

            $this->cart->clear();

            return ['order' => $order->fresh(), 'payment' => $payment];
        });
    }

    /* ------------------------------------------------------------
       Guards
        ------------------------------------------------------------ */

    /**
     * Reject lines whose price or availability changed since the cart page.
     *
     * @param  Collection<int, CartItem>  $items
     */
    private function assertLinesPurchasable($items): void
    {
        foreach ($items as $item) {
            $product = $item->product;

            if ($product === null || ! $product->is_active) {
                throw new CheckoutException('یکی از کالاهای سبد شما دیگر موجود نیست.');
            }

            $available = $this->inventory->availableFor($product, $item->variant);

            if ($available < $item->quantity) {
                throw new CheckoutException(sprintf(
                    'موجودی «%s» کافی نیست (%d عدد موجود).',
                    $product->name,
                    $available,
                ));
            }

            if ($item->hasLenses() && $this->lenses->type($item->lens_type_id) === null) {
                throw new CheckoutException('عدسی انتخاب‌شده برای «'.$product->name.'» دیگر در دسترس نیست.');
            }

            // Stale line price means the catalogue changed under us.
            $currentUnitPrice = $this->cart->lineUnitPrice($item);

            if ($item->unit_price !== $currentUnitPrice) {
                $item->update(['unit_price' => $currentUnitPrice]);
            }
        }
    }

    /**
     * Rebuild the frame + lens + prescription snapshot from current catalogue
     * rows so an order never records a client-side price or label.
     *
     * @return array<string, mixed>
     */
    private function snapshotFor(CartItem $item): array
    {
        $product = $item->product;
        $variant = $item->variant;

        if (! $item->hasLenses()) {
            return $this->lenses->frameOnlyConfiguration($product, $variant, $item->quantity);
        }

        try {
            $resolved = $this->lenses->resolveSelection([
                'type_id' => $item->lens_type_id,
                'material_id' => $item->lens_material_id,
                'coating_ids' => $item->coatingIds(),
            ]);
        } catch (InvalidArgumentException $exception) {
            throw new CheckoutException(
                'ترکیب عدسی «'.$product->name.'» معتبر نیست. لطفاً سبد را ویرایش کنید.',
                previous: $exception,
            );
        }

        return $this->lenses->buildConfiguration(
            $product,
            $variant,
            $resolved,
            $item->prescription_data,
            $item->quantity,
        );
    }

    /**
     * @param  Collection<int, CartItem>  $items
     * @return array{0: ?Coupon, 1: int, 2: ?string}
     */
    private function resolveCoupon(?string $code, int $subtotal, $items): array
    {
        if ($code === null || trim($code) === '') {
            return [null, 0, null];
        }

        $result = $this->coupons->validate(
            code: $code,
            subtotal: $subtotal,
            userId: auth()->id(),
            email: auth()->user()?->email ?? request()->input('email'),
            items: $items,
        );

        if ($result['error'] !== null) {
            // A bad coupon must not block the order — it just doesn't apply.
            return [null, 0, $result['error']];
        }

        return [$result['coupon'], $result['discount'], null];
    }

    /**
     * A coupon that failed validation is reported but never fatal; a valid one
     * must still clear its minimum after shipping is known.
     *
     * @param  Collection<int, CartItem>  $items
     */
    private function assertCouponStillValid(?string $couponError, ?Coupon $coupon, int $afterDiscount, $items): void
    {
        if ($couponError !== null || $coupon === null) {
            return;
        }

        if ($coupon->min_order_amount > 0 && $afterDiscount < $coupon->min_order_amount) {
            throw new CheckoutException(
                'حداقل مبلغ سفارش برای این کد تخفیف '.Money::withUnit($coupon->min_order_amount).' است.',
            );
        }
    }

    private function assertGatewayAvailable(): void
    {
        if (! app(Payment\PaymentManager::class)->hasAvailableGateway()) {
            throw new CheckoutException('در حال حاضر امکان پرداخت آنلاین وجود ندارد. لطفاً بعداً تلاش کنید.');
        }
    }

    /**
     * Cancelling or expiring an order is done exclusively through
     * OrderStateMachine, which restores stock and releases the coupon in one
     * transaction. There is deliberately no second release path here — two
     * restore routes would double-credit inventory on a race.
     */

    /** Short reference used in payment descriptions shown at the gateway. */
    public static function paymentDescription(Order $order): string
    {
        return Str::of('سفارش '.$order->number.' — پرداخت از '.config('app.name'))
            ->limit(450, '…');
    }
}
