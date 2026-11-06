<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderStateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class OrderStateMachineTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create([
            'price' => 1_000_000,
            'stock' => 20,
            'category_id' => Category::factory()->create()->id,
            'is_active' => true,
        ]);
    }

    private function order(int $quantity = 2): Order
    {
        app(CartService::class)->add($this->product, null, $quantity);

        return app(CheckoutService::class)->place([
            'email' => 'buyer@example.com',
            'phone' => '09121234567',
            'first_name' => 'خریدار',
            'last_name' => 'تست',
            'province' => 'سمنان',
            'city' => 'شاهرود',
            'postal_code' => '3610000000',
            'address' => 'خیابان نمونه، پلاک ۱',
            'shipping_method' => 'post',
        ])['order'];
    }

    private function machine(): OrderStateMachine
    {
        return app(OrderStateMachine::class);
    }

    public function test_the_happy_path_moves_pending_to_delivered(): void
    {
        $order = $this->order();

        $this->machine()->transition($order, OrderStatus::Paid);
        $this->machine()->transition($order, OrderStatus::Processing);
        $this->machine()->transition($order, OrderStatus::Shipped);
        $order = $this->machine()->transition($order, OrderStatus::Delivered);

        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertNotNull($order->shipped_at);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_every_transition_is_recorded_in_history(): void
    {
        $order = $this->order();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->machine()->transition($order, OrderStatus::Paid, 'پرداخت تایید شد', $admin->id);
        $this->machine()->transition($order, OrderStatus::Processing, 'در حال آماده‌سازی');

        $history = $order->statusHistory()->reorder()->orderBy('id')->get();

        $this->assertCount(2, $history);
        $this->assertSame('pending', $history[0]->from_status);
        $this->assertSame('paid', $history[0]->to_status);
        $this->assertSame('پرداخت تایید شد', $history[0]->note);
        $this->assertSame($admin->id, $history[0]->user_id);
        $this->assertSame('processing', $history[1]->to_status);
    }

    public function test_an_illegal_transition_is_refused(): void
    {
        $order = $this->order();

        $this->expectException(InvalidArgumentException::class);

        // Pending straight to delivered skips payment and shipment.
        $this->machine()->transition($order, OrderStatus::Delivered);
    }

    public function test_a_cancelled_order_cannot_be_shipped(): void
    {
        $order = $this->order();
        $this->machine()->transition($order, OrderStatus::Cancelled);

        $this->expectException(InvalidArgumentException::class);

        $this->machine()->transition($order->fresh(), OrderStatus::Shipped);
    }

    public function test_cancelling_returns_the_stock(): void
    {
        $order = $this->order(3);

        $this->assertSame(17, $this->product->fresh()->stock);

        $this->machine()->transition($order, OrderStatus::Cancelled);

        $this->assertSame(20, $this->product->fresh()->stock);
    }

    public function test_cancelling_twice_does_not_return_stock_twice(): void
    {
        $order = $this->order(3);
        $this->machine()->transition($order, OrderStatus::Cancelled);

        // A repeated request is a no-op, never an error and never a restock.
        $this->machine()->transition($order->fresh(), OrderStatus::Cancelled);

        $this->assertSame(20, $this->product->fresh()->stock);
    }

    public function test_a_cancelled_paid_order_keeps_its_payment_status(): void
    {
        $order = $this->order();
        $order->update(['payment_status' => PaymentStatus::Paid]);
        $this->machine()->transition($order, OrderStatus::Paid);

        $cancelled = $this->machine()->transition($order->fresh(), OrderStatus::Cancelled);

        // Money moved: a refund is an explicit action, not a side effect.
        $this->assertSame(PaymentStatus::Paid, $cancelled->payment_status);
        $this->assertNotNull($cancelled->cancelled_at);
    }

    public function test_the_payment_timestamp_is_not_overwritten(): void
    {
        $order = $this->order();
        $order->update(['paid_at' => now()->subDays(3)]);
        $original = $order->fresh()->paid_at;

        $this->machine()->transition($order->fresh(), OrderStatus::Paid);

        $this->assertTrue($original->equalTo($order->fresh()->paid_at));
    }

    public function test_available_targets_only_lists_legal_moves(): void
    {
        $order = $this->order();

        $targets = $this->machine()->availableTargets($order);

        $this->assertArrayHasKey('paid', $targets);
        $this->assertArrayHasKey('cancelled', $targets);
        $this->assertArrayNotHasKey('delivered', $targets);
    }

    public function test_the_status_change_is_written_to_the_activity_log(): void
    {
        $order = $this->order();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->machine()->transition($order, OrderStatus::Paid, null, $admin->id);

        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'order.status.paid',
            'user_id' => $admin->id,
        ]);
    }
}
