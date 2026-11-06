<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\CheckoutException;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::factory()->create();

        $this->product = Product::factory()->create([
            'name' => 'عینک تسویه',
            'price' => 1_000_000,
            'stock' => 10,
            'category_id' => $category->id,
            'is_active' => true,
        ]);
    }

    /** @return array<string, string> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'email' => 'buyer@example.com',
            'phone' => '09121234567',
            'first_name' => 'خریدار',
            'last_name' => 'تست',
            'province' => 'سمنان',
            'city' => 'شاهرود',
            'postal_code' => '3610000000',
            'address' => 'خیابان نمونه، پلاک ۱',
            'shipping_method' => 'post',
        ], $overrides);
    }

    public function test_placing_an_order_creates_it_from_server_side_figures(): void
    {
        app(CartService::class)->add($this->product, null, 2);

        ['order' => $order] = app(CheckoutService::class)->place($this->payload());

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(2_000_000, $order->subtotal);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(1, $order->addresses()->count());
        $this->assertGreaterThan($order->subtotal, $order->grand_total, 'Shipping must be added.');
    }

    public function test_placing_an_order_decrements_stock(): void
    {
        app(CartService::class)->add($this->product, null, 3);

        app(CheckoutService::class)->place($this->payload());

        $this->assertSame(7, $this->product->fresh()->stock);
    }

    public function test_placing_an_order_empties_the_cart(): void
    {
        $cart = app(CartService::class);
        $cart->add($this->product, null, 1);

        app(CheckoutService::class)->place($this->payload());

        $this->assertSame(0, $cart->count());
    }

    public function test_a_client_supplied_price_is_ignored(): void
    {
        app(CartService::class)->add($this->product, null, 1);

        ['order' => $order] = app(CheckoutService::class)->place($this->payload([
            'subtotal' => 1,
            'grand_total' => 1,
        ]));

        $this->assertSame(1_000_000, $order->subtotal);
    }

    public function test_an_empty_cart_cannot_be_checked_out(): void
    {
        $this->expectException(CheckoutException::class);

        app(CheckoutService::class)->place($this->payload());
    }

    public function test_an_order_is_refused_when_stock_ran_out_after_the_cart_was_filled(): void
    {
        app(CartService::class)->add($this->product, null, 2);

        // Someone else buys the remaining units first.
        $this->product->update(['stock' => 1]);

        $this->expectException(CheckoutException::class);

        app(CheckoutService::class)->place($this->payload());
    }

    public function test_the_order_records_the_shipping_method_fee(): void
    {
        app(CartService::class)->add($this->product, null, 1);

        ['order' => $order] = app(CheckoutService::class)->place($this->payload([
            'shipping_method' => 'express',
        ]));

        $this->assertSame('express', $order->shipping_method);
        $this->assertSame(550_000, $order->shipping_total);
    }

    public function test_free_shipping_applies_above_the_threshold(): void
    {
        $expensive = Product::factory()->create([
            'price' => 6_000_000,
            'stock' => 5,
            'category_id' => $this->product->category_id,
            'is_active' => true,
        ]);

        app(CartService::class)->add($expensive, null, 1);

        ['order' => $order] = app(CheckoutService::class)->place($this->payload());

        $this->assertSame(0, $order->shipping_total);
    }

    public function test_an_unknown_shipping_method_is_rejected(): void
    {
        app(CartService::class)->add($this->product, null, 1);

        $this->expectException(CheckoutException::class);

        app(CheckoutService::class)->place($this->payload(['shipping_method' => 'teleport']));
    }

    public function test_a_coupon_is_applied_and_consumed_once(): void
    {
        $coupon = Coupon::create([
            'code' => 'TEN',
            'type' => CouponType::Percentage,
            'value' => 10,
            'min_order_amount' => 0,
            'per_user_limit' => 1,
            'usage_limit' => 5,
            'is_active' => true,
        ]);

        app(CartService::class)->add($this->product, null, 2);

        ['order' => $order] = app(CheckoutService::class)->place($this->payload([
            'coupon_code' => 'TEN',
        ]));

        $this->assertSame(200_000, $order->discount_total);
        $this->assertSame($coupon->id, $order->coupon_id);
        $this->assertSame(1, $coupon->usages()->count());
    }

    public function test_a_variant_price_is_used_when_the_line_has_a_variant(): void
    {
        $product = Product::factory()->create([
            'price' => 1_000_000,
            'stock' => 0,
            'category_id' => $this->product->category_id,
            'is_active' => true,
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 1_750_000,
            'stock' => 4,
        ]);

        app(CartService::class)->add($product, $variant->id, 1);

        ['order' => $order] = app(CheckoutService::class)->place($this->payload());

        $this->assertSame(1_750_000, $order->subtotal);
        $this->assertSame($variant->id, $order->items()->first()->variant_id);
    }

    /* ------------------------------------------------------------
       HTTP validation
       ------------------------------------------------------------ */

    public function test_an_invalid_mobile_number_is_rejected(): void
    {
        $this->post(route('checkout.place'), $this->payload(['phone' => '12345']))
            ->assertSessionHasErrors('phone');
    }

    public function test_an_invalid_postal_code_is_rejected(): void
    {
        $this->post(route('checkout.place'), $this->payload(['postal_code' => '12']))
            ->assertSessionHasErrors('postal_code');
    }

    public function test_an_invalid_shipping_method_is_rejected(): void
    {
        $this->post(route('checkout.place'), $this->payload(['shipping_method' => 'rocket']))
            ->assertSessionHasErrors('shipping_method');
    }

    public function test_checkout_with_an_empty_cart_redirects_back_to_the_cart(): void
    {
        $this->get(route('checkout.show'))
            ->assertRedirect(route('cart.index'));
    }

    public function test_the_checkout_page_requires_a_valid_email(): void
    {
        $this->post(route('checkout.place'), $this->payload(['email' => 'not-an-email']))
            ->assertSessionHasErrors('email');
    }

    public function test_order_numbers_are_unique(): void
    {
        $first = Order::generateNumber();
        $second = Order::generateNumber();

        $this->assertNotSame($first, $second);
    }
}
