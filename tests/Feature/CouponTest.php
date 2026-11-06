<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    private function service(): CouponService
    {
        return app(CouponService::class);
    }

    private function percentageCoupon(array $overrides = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'SAVE10',
            'type' => CouponType::Percentage,
            'value' => 10,
            'min_order_amount' => 0,
            'max_discount_amount' => null,
            'usage_limit' => null,
            'per_user_limit' => 1,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'is_active' => true,
        ], $overrides));
    }

    public function test_a_percentage_coupon_discounts_the_subtotal(): void
    {
        $this->percentageCoupon();

        $result = $this->service()->validate('SAVE10', 1_000_000, null, null);

        $this->assertNull($result['error']);
        $this->assertSame(100_000, $result['discount']);
    }

    public function test_a_percentage_discount_is_capped_by_max_discount(): void
    {
        $this->percentageCoupon(['max_discount_amount' => 50_000]);

        $result = $this->service()->validate('SAVE10', 1_000_000, null, null);

        $this->assertSame(50_000, $result['discount']);
    }

    public function test_a_fixed_coupon_discounts_a_flat_amount(): void
    {
        Coupon::create([
            'code' => 'FLAT100',
            'type' => CouponType::Fixed,
            'value' => 100_000,
            'min_order_amount' => 0,
            'per_user_limit' => 1,
            'is_active' => true,
        ]);

        $this->assertSame(100_000, $this->service()->validate('FLAT100', 500_000, null, null)['discount']);
    }

    public function test_a_fixed_discount_never_exceeds_the_subtotal(): void
    {
        Coupon::create([
            'code' => 'BIG',
            'type' => CouponType::Fixed,
            'value' => 900_000,
            'min_order_amount' => 0,
            'per_user_limit' => 1,
            'is_active' => true,
        ]);

        $this->assertSame(100_000, $this->service()->validate('BIG', 100_000, null, null)['discount']);
    }

    public function test_an_unknown_code_is_reported_as_an_error(): void
    {
        $result = $this->service()->validate('NOPE', 1_000_000, null, null);

        $this->assertNotNull($result['error']);
        $this->assertNull($result['coupon']);
        $this->assertSame(0, $result['discount']);
    }

    public function test_an_inactive_code_is_rejected(): void
    {
        $this->percentageCoupon(['is_active' => false]);

        $this->assertNotNull($this->service()->validate('SAVE10', 1_000_000, null, null)['error']);
    }

    public function test_a_code_outside_its_window_is_rejected(): void
    {
        $this->percentageCoupon([
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
        ]);

        $this->assertNotNull($this->service()->validate('SAVE10', 1_000_000, null, null)['error']);
    }

    public function test_the_minimum_order_amount_is_enforced(): void
    {
        $this->percentageCoupon(['min_order_amount' => 2_000_000]);

        $this->assertNotNull($this->service()->validate('SAVE10', 1_000_000, null, null)['error']);
        $this->assertNull($this->service()->validate('SAVE10', 2_500_000, null, null)['error']);
    }

    public function test_the_global_usage_limit_is_enforced(): void
    {
        $coupon = $this->percentageCoupon(['usage_limit' => 1]);

        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id]);

        $this->service()->consume($coupon, $user->id, $user->email, $order->id);

        $this->assertNotNull($this->service()->validate('SAVE10', 1_000_000, $user->id, $user->email)['error']);
    }

    public function test_the_per_user_limit_is_enforced(): void
    {
        $coupon = $this->percentageCoupon(['usage_limit' => 10, 'per_user_limit' => 1]);

        $user = User::factory()->create();
        $firstOrder = Order::factory()->create(['user_id' => $user->id]);

        $this->service()->consume($coupon, $user->id, $user->email, $firstOrder->id);

        $other = User::factory()->create();

        $this->assertNotNull($this->service()->validate('SAVE10', 1_000_000, $user->id, $user->email)['error']);
        $this->assertNull($this->service()->validate('SAVE10', 1_000_000, $other->id, $other->email)['error']);
    }

    public function test_consuming_records_a_usage_row(): void
    {
        $coupon = $this->percentageCoupon();
        $user = User::factory()->create();

        $order = Order::factory()->create(['user_id' => $user->id]);

        $usage = $this->service()->consume($coupon, $user->id, $user->email, $order->id);

        $this->assertSame($coupon->id, $usage->coupon_id);
        $this->assertSame($order->id, $usage->order_id);
        $this->assertSame(1, $coupon->usages()->count());
    }

    public function test_releasing_a_coupon_frees_the_usage_slot(): void
    {
        $coupon = $this->percentageCoupon(['usage_limit' => 1]);
        $user = User::factory()->create();

        $order = Order::factory()->create(['user_id' => $user->id]);

        $this->service()->consume($coupon, $user->id, $user->email, $order->id);
        $this->service()->release($coupon->id, $order->id);

        $this->assertSame(0, $coupon->usages()->count());
        $this->assertNull($this->service()->validate('SAVE10', 1_000_000, $user->id, $user->email)['error']);
    }

    public function test_a_restricted_coupon_only_discounts_the_eligible_lines(): void
    {
        $category = Category::factory()->create();

        $eligible = Product::factory()->create(['price' => 1_000_000, 'category_id' => $category->id]);
        $excluded = Product::factory()->create(['price' => 5_000_000, 'category_id' => Category::factory()->create()->id]);

        $coupon = $this->percentageCoupon(['type' => CouponType::Fixed, 'value' => 500_000]);
        $coupon->products()->attach($eligible->id);

        $cart = Cart::create(['session_id' => 'coupon-test']);

        $cart->items()->create(['product_id' => $eligible->id, 'quantity' => 1, 'unit_price' => 1_000_000]);
        $cart->items()->create(['product_id' => $excluded->id, 'quantity' => 1, 'unit_price' => 5_000_000]);

        $items = $cart->items()->with('product')->get();

        $result = $this->service()->validate('SAVE10', 6_000_000, null, null, $items);

        // Only the 1,000,000 line is eligible, so the discount is capped there.
        $this->assertNull($result['error']);
        $this->assertSame(500_000, $result['discount']);
    }

    public function test_an_invalid_coupon_code_shows_an_error(): void
    {
        $this->from(route('cart.index'))
            ->post(route('cart.coupon'), ['code' => 'DOESNOTEXIST'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('cart');
    }
}
