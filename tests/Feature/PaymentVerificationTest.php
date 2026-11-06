<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutException;
use App\Services\CheckoutService;
use App\Services\Payment\FakeGateway;
use App\Services\PaymentProcessingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::factory()->create();

        $this->product = Product::factory()->create([
            'price' => 1_000_000,
            'stock' => 20,
            'category_id' => $category->id,
            'is_active' => true,
        ]);
    }

    private function order(): Order
    {
        app(CartService::class)->add($this->product, null, 2);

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

    /** @return array{0: Order, 1: Payment, 2: string} */
    private function initiatedOrder(): array
    {
        $order = $this->order();

        ['payment' => $payment, 'redirect_url' => $url] = app(PaymentProcessingService::class)
            ->initiate($order, FakeGateway::NAME);

        return [$order->refresh(), $payment, $url];
    }

    public function test_initiating_a_payment_creates_a_pending_attempt_and_a_redirect(): void
    {
        [$order, $payment, $url] = $this->initiatedOrder();

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame($order->grand_total, $payment->amount);
        $this->assertSame('IRT', $payment->currency);
        $this->assertNotSame('', $url);
        $this->assertNotNull($payment->authority);
    }

    public function test_the_order_is_not_paid_before_the_callback_is_verified(): void
    {
        [$order] = $this->initiatedOrder();

        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->status);
    }

    public function test_a_verified_callback_marks_the_order_paid(): void
    {
        [$order, $payment] = $this->initiatedOrder();

        $result = app(PaymentProcessingService::class)
            ->handleCallback(FakeGateway::NAME, ['Authority' => $payment->authority, 'Status' => 'OK']);

        $this->assertSame('paid', $result['outcome']);
        $this->assertSame(PaymentStatus::Paid, $result['payment']->status);
        $this->assertSame(OrderStatus::Paid, $result['order']->status);
        $this->assertSame(PaymentStatus::Paid, $result['order']->payment_status);
        $this->assertNotNull($result['payment']->ref_id);
        $this->assertNotNull($result['payment']->paid_at);
    }

    public function test_a_cancelled_return_never_marks_the_order_paid(): void
    {
        [$order, $payment] = $this->initiatedOrder();

        $result = app(PaymentProcessingService::class)
            ->handleCallback(FakeGateway::NAME, ['Authority' => $payment->authority, 'Status' => 'NOK']);

        $this->assertSame('cancelled', $result['outcome']);
        $this->assertNotSame(PaymentStatus::Paid, $result['payment']->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_a_status_of_ok_with_a_forged_authority_does_not_settle_anything(): void
    {
        $this->initiatedOrder();

        $this->expectException(CheckoutException::class);

        app(PaymentProcessingService::class)
            ->handleCallback(FakeGateway::NAME, ['Authority' => 'FORGED-AUTHORITY', 'Status' => 'OK']);
    }

    public function test_a_second_callback_is_idempotent(): void
    {
        [$order, $payment] = $this->initiatedOrder();

        $service = app(PaymentProcessingService::class);

        $first = $service->handleCallback(FakeGateway::NAME, ['Authority' => $payment->authority, 'Status' => 'OK']);
        $stock = $this->product->fresh()->stock;

        $second = $service->handleCallback(FakeGateway::NAME, ['Authority' => $payment->authority, 'Status' => 'OK']);

        $this->assertSame('paid', $first['outcome']);
        $this->assertSame('already_paid', $second['outcome']);
        $this->assertSame(1, $order->payments()->where('status', PaymentStatus::Paid)->count());
        $this->assertSame($stock, $this->product->fresh()->stock, 'Stock must not be released twice.');
    }

    public function test_the_amount_verified_is_the_amount_we_requested(): void
    {
        [$order, $payment] = $this->initiatedOrder();

        // A tampering client cannot lower the verified amount.
        app(PaymentProcessingService::class)
            ->handleCallback(FakeGateway::NAME, ['Authority' => $payment->authority, 'Status' => 'OK', 'Amount' => 1000]);

        $this->assertSame($order->grand_total, $payment->fresh()->amount);
    }

    public function test_a_paid_order_cannot_be_paid_again(): void
    {
        [$order, $payment] = $this->initiatedOrder();

        app(PaymentProcessingService::class)
            ->handleCallback(FakeGateway::NAME, ['Authority' => $payment->authority, 'Status' => 'OK']);

        $this->expectException(CheckoutException::class);

        app(PaymentProcessingService::class)->initiate($order->fresh());
    }

    public function test_a_cancelled_order_cannot_be_paid(): void
    {
        $order = $this->order();
        $order->update(['status' => OrderStatus::Cancelled]);

        $this->expectException(CheckoutException::class);

        app(PaymentProcessingService::class)->initiate($order->fresh(), FakeGateway::NAME);
    }

    public function test_a_failed_verification_leaves_the_order_pending(): void
    {
        [$order, $payment] = $this->initiatedOrder();

        // Force the fake gateway into its cancelled branch: verification fails.
        $payment->update(['authority' => FakeGateway::cancelledAuthority()]);

        $result = app(PaymentProcessingService::class)
            ->handleCallback(FakeGateway::NAME, ['Authority' => $payment->authority, 'Status' => 'OK']);

        $this->assertSame('failed', $result['outcome']);
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_a_callback_without_an_authority_is_rejected(): void
    {
        $this->expectException(CheckoutException::class);

        app(PaymentProcessingService::class)->handleCallback(FakeGateway::NAME, ['Status' => 'OK']);
    }

    /* ------------------------------------------------------------
       The browser flow
       ------------------------------------------------------------ */

    public function test_the_public_callback_route_reports_a_paid_order(): void
    {
        [$order, $payment] = $this->initiatedOrder();

        $this->get(route('payment.callback', [
            'gateway' => FakeGateway::NAME,
            'Authority' => $payment->authority,
            'Status' => 'OK',
        ]))->assertRedirect(route('payment.result', $order));

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_the_payment_start_route_redirects_to_the_gateway(): void
    {
        $order = $this->order();

        $this->withSession(['guest_orders' => [$order->id]])
            ->post(route('payment.initiate', $order))
            ->assertRedirect()
            ->assertRedirectContains('dev/bank');
    }

    public function test_another_customers_order_cannot_be_paid(): void
    {
        $order = $this->order();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->post(route('payment.initiate', $order))
            ->assertNotFound();
    }

    public function test_a_guest_cannot_pay_an_order_they_never_placed(): void
    {
        $order = $this->order();

        $this->post(route('payment.initiate', $order))->assertNotFound();
    }
}
