<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\InventoryMovement;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Stock authority.
 *
 * Every change to an on-hand quantity goes through here and writes an
 * inventory_movements row in the same transaction, so the movement log always
 * reconciles with the current level. Decrement uses a conditional update so
 * concurrent checkouts cannot drive stock negative.
 */
class InventoryService
{
    /**
     * Units a customer may still buy for a product/variant combination.
     */
    public function availableFor(Product $product, ?ProductVariant $variant = null): int
    {
        if ($variant !== null) {
            return max(0, (int) $variant->fresh()?->stock);
        }

        // No variant: if the product has active variants, the customer must
        // pick one, so the flat product stock applies only when there are none.
        if ($product->activeVariants()->exists()) {
            return 0;
        }

        return max(0, (int) $product->fresh()?->stock);
    }

    /**
     * Reserve stock for a purchase. Throws when the requested quantity is not
     * available — callers run this inside the order transaction.
     *
     * @throws RuntimeException
     */
    public function decrement(Product $product, ?ProductVariant $variant, int $quantity, ?int $orderId = null, ?int $userId = null): void
    {
        if ($quantity <= 0) {
            throw new RuntimeException('Quantity must be positive.');
        }

        if ($variant !== null) {
            $this->adjustVariant($variant, -$quantity, MovementType::Sale, $orderId, $userId, 'Order #'.($orderId ?? '-'));

            return;
        }

        if ($product->activeVariants()->exists()) {
            throw new RuntimeException('Product requires a variant selection.');
        }

        $this->adjustProduct($product, -$quantity, MovementType::Sale, $orderId, $userId, 'Order #'.($orderId ?? '-'));
    }

    /** Put units back (cancelled order, customer return). */
    public function increment(Product $product, ?ProductVariant $variant, int $quantity, MovementType $type, ?int $orderId = null, ?int $userId = null, ?string $note = null): void
    {
        if ($quantity <= 0) {
            throw new RuntimeException('Quantity must be positive.');
        }

        if ($variant !== null) {
            $this->adjustVariant($variant, $quantity, $type, $orderId, $userId, $note);

            return;
        }

        $this->adjustProduct($product, $quantity, $type, $orderId, $userId, $note);
    }

    /**
     * Admin correction. The new absolute level is given; the delta is derived
     * so the movement log stays truthful.
     */
    public function setLevel(Product $product, ?ProductVariant $variant, int $newLevel, ?int $userId = null, ?string $note = null): void
    {
        if ($newLevel < 0) {
            throw new RuntimeException('Stock level cannot be negative.');
        }

        $current = $variant !== null ? (int) $variant->stock : (int) $product->stock;
        $delta = $newLevel - $current;

        if ($delta === 0) {
            return;
        }

        $type = $delta > 0 ? MovementType::Adjustment : MovementType::Damage;

        if ($variant !== null) {
            $this->adjustVariant($variant, $delta, $type, null, $userId, $note ?? 'Manual adjustment');

            return;
        }

        $this->adjustProduct($product, $delta, $type, null, $userId, $note ?? 'Manual adjustment');
    }

    /* ------------------------------------------------------------
       Low-level, transaction-safe writes
       ------------------------------------------------------------ */

    private function adjustVariant(ProductVariant $variant, int $delta, MovementType $type, ?int $orderId, ?int $userId, ?string $note): void
    {
        DB::transaction(function () use ($variant, $delta, $type, $orderId, $userId, $note) {
            $affected = DB::table('product_variants')
                ->where('id', $variant->id)
                ->where('stock', '>=', abs($delta) > 0 && $delta < 0 ? abs($delta) : 0)
                ->update([
                    'stock' => DB::raw('stock + '.(int) $delta),
                    'updated_at' => now(),
                ]);

            // For a decrement the guard above is what prevents going negative.
            if ($delta < 0 && $affected === 0) {
                throw new RuntimeException('Insufficient stock for variant '.$variant->sku);
            }

            $variant->refresh();

            $this->log($variant->product_id, $variant->id, $delta, $type, $orderId, $userId, $note, (int) $variant->stock);
        });
    }

    private function adjustProduct(Product $product, int $delta, MovementType $type, ?int $orderId, ?int $userId, ?string $note): void
    {
        DB::transaction(function () use ($product, $delta, $type, $orderId, $userId, $note) {
            $query = DB::table('products')->where('id', $product->id);

            if ($delta < 0) {
                $query->where('stock', '>=', abs($delta));
            }

            $affected = $query->update([
                'stock' => DB::raw('stock + '.(int) $delta),
                'updated_at' => now(),
            ]);

            if ($delta < 0 && $affected === 0) {
                throw new RuntimeException('Insufficient stock for product '.$product->sku);
            }

            $product->refresh();

            $this->log($product->id, null, $delta, $type, $orderId, $userId, $note, (int) $product->stock);
        });
    }

    private function log(
        int $productId,
        ?int $variantId,
        int $delta,
        MovementType $type,
        ?int $orderId,
        ?int $userId,
        ?string $note,
        int $stockAfter,
    ): void {
        InventoryMovement::create([
            'product_id' => $productId,
            'variant_id' => $variantId,
            'type' => $type,
            'quantity_change' => $delta,
            'stock_after' => $stockAfter,
            'user_id' => $userId,
            'order_id' => $orderId,
            'reference' => $orderId !== null ? 'order:'.$orderId : null,
            'note' => $note,
        ]);
    }

    /**
     * Restore every line of an order — used when a paid order is cancelled.
     *
     * @param  Collection<int, OrderItem>  $items
     */
    public function restoreOrderItems($items, ?int $userId = null): void
    {
        foreach ($items as $item) {
            if ($item->product_id === null) {
                continue;
            }

            $product = Product::find($item->product_id);

            if ($product === null) {
                continue;
            }

            $variant = $item->variant_id !== null
                ? $product->variants()->whereKey($item->variant_id)->first()
                : null;

            $this->increment(
                $product,
                $variant,
                $item->quantity,
                MovementType::Return,
                $item->order_id,
                $userId,
                'Restocked from cancelled order',
            );
        }
    }

    /** @return array<int, array{product: Product, variant: ?ProductVariant, stock: int}> */
    public function lowStock(int $threshold): array
    {
        $results = [];

        $products = Product::query()
            ->where('is_active', true)
            ->whereDoesntHave('activeVariants')
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->where('stock', '>=', 0)
            ->orderBy('stock')
            ->get();

        foreach ($products as $product) {
            if ($product->stock <= $threshold) {
                $results[] = ['product' => $product, 'variant' => null, 'stock' => $product->stock];
            }
        }

        $variants = ProductVariant::query()
            ->where('is_active', true)
            ->where('stock', '<=', $threshold)
            ->with('product')
            ->orderBy('stock')
            ->get();

        foreach ($variants as $variant) {
            if ($variant->product !== null) {
                $results[] = ['product' => $variant->product, 'variant' => $variant, 'stock' => $variant->stock];
            }
        }

        return $results;
    }
}
