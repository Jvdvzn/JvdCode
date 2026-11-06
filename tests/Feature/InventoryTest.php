<?php

namespace Tests\Feature;

use App\Enums\MovementType;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private InventoryService $inventory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inventory = app(InventoryService::class);

        $this->product = Product::factory()->create([
            'price' => 1_000_000,
            'stock' => 10,
            'category_id' => Category::factory()->create()->id,
            'is_active' => true,
        ]);
    }

    public function test_available_quantity_reads_the_product_stock(): void
    {
        $this->assertSame(10, $this->inventory->availableFor($this->product));
    }

    public function test_a_variant_stock_wins_over_the_product_stock(): void
    {
        $variant = ProductVariant::factory()->create(['product_id' => $this->product->id, 'stock' => 3]);

        $this->assertSame(3, $this->inventory->availableFor($this->product, $variant));
    }

    public function test_decrementing_writes_a_stock_movement(): void
    {
        $this->inventory->decrement($this->product, null, 4, null, null);

        $this->assertSame(6, $this->product->fresh()->stock);
        $this->assertSame(1, InventoryMovement::query()->count());
        $this->assertSame(-4, InventoryMovement::query()->first()->quantity_change);
        $this->assertSame(MovementType::Sale, InventoryMovement::query()->first()->type);
    }

    public function test_incrementing_writes_a_restock_movement(): void
    {
        $this->inventory->increment($this->product, null, 5, MovementType::Restock, null, null, 'ورود مجدد');

        $this->assertSame(15, $this->product->fresh()->stock);
        $this->assertSame(MovementType::Restock, InventoryMovement::query()->first()->type);
    }

    public function test_decrementing_below_zero_is_refused(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->inventory->decrement($this->product, null, 11);
    }

    public function test_a_refused_decrement_leaves_the_stock_untouched(): void
    {
        try {
            $this->inventory->decrement($this->product, null, 11);
        } catch (\RuntimeException) {
            // expected
        }

        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_two_competing_decrements_cannot_oversell(): void
    {
        // Two carts each hold 6 of the 10 available units.
        $this->inventory->decrement($this->product, null, 6);

        $this->expectException(\RuntimeException::class);

        // The second checkout must fail rather than take the stock to -2.
        $this->inventory->decrement($this->product->fresh(), null, 6);
    }

    public function test_sequential_decrements_stop_exactly_at_zero(): void
    {
        $this->inventory->decrement($this->product, null, 6);
        $this->inventory->decrement($this->product->fresh(), null, 4);

        $this->assertSame(0, $this->product->fresh()->stock);

        $this->expectException(\RuntimeException::class);
        $this->inventory->decrement($this->product->fresh(), null, 1);
    }

    public function test_setting_a_level_records_the_delta(): void
    {
        $this->inventory->setLevel($this->product, null, 7, null, 'شمارش انبار');

        $this->assertSame(7, $this->product->fresh()->stock);

        $movement = InventoryMovement::query()->first();
        $this->assertSame(-3, $movement->quantity_change);
        $this->assertSame(7, $movement->stock_after);
    }

    public function test_setting_the_same_level_writes_no_movement(): void
    {
        $this->inventory->setLevel($this->product, null, 10);

        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_a_variant_level_is_tracked_separately(): void
    {
        $variant = ProductVariant::factory()->create(['product_id' => $this->product->id, 'stock' => 5]);

        $this->inventory->decrement($this->product, $variant, 2);

        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertSame(10, $this->product->fresh()->stock, 'The parent stock must not move.');
    }

    public function test_low_stock_reports_products_under_the_threshold(): void
    {
        Product::factory()->create([
            'stock' => 2,
            'category_id' => $this->product->category_id,
            'is_active' => true,
        ]);

        $low = $this->inventory->lowStock(3);

        $this->assertNotEmpty($low);
    }

    public function test_restoring_an_order_returns_every_line(): void
    {
        $this->inventory->decrement($this->product, null, 3);

        $variant = ProductVariant::factory()->create(['product_id' => $this->product->id, 'stock' => 5]);

        $this->inventory->decrement($this->product, $variant, 2);

        $this->assertSame(7, $this->product->fresh()->stock);
        $this->assertSame(3, $variant->fresh()->stock);

        $order = Order::factory()->create();

        $base = [
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'sku' => $this->product->sku,
            'unit_price' => 1_000_000,
            'line_total' => 1_000_000,
        ];

        $order->items()->create($base + ['variant_id' => null, 'quantity' => 3]);
        $order->items()->create($base + ['variant_id' => $variant->id, 'quantity' => 2]);

        $this->inventory->restoreOrderItems($order->items()->get());

        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertSame(5, $variant->fresh()->stock);
    }
}
