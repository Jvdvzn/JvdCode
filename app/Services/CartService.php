<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;

/**
 * Server-authoritative shopping cart.
 *
 * Prices are always re-read from the database on write and again at checkout
 * — the value stored on the cart line is a convenience for display only, never
 * a source of truth. Stock is enforced here so a client cannot oversell.
 */
class CartService
{
    /** Highest quantity a single line may reach. */
    public const MAX_QUANTITY = 20;

    private ?Cart $cart = null;

    public function __construct(
        private readonly InventoryService $inventory,
        private readonly CouponService $coupons,
    ) {}

    /* ------------------------------------------------------------
       Resolution
       ------------------------------------------------------------ */

    public function cart(): Cart
    {
        if ($this->cart !== null) {
            return $this->cart;
        }

        $user = auth()->user();
        $sessionId = session()->getId();

        if ($user !== null) {
            $this->cart = Cart::firstOrCreate(['user_id' => $user->id]);

            // A guest cart may already exist for this session — merge it in.
            if ($sessionId !== '') {
                $guest = Cart::where('session_id', $sessionId)->whereNull('user_id')->first();
                if ($guest !== null && $guest->id !== $this->cart->id) {
                    $this->merge($guest, $this->cart);
                    $guest->delete();
                }
            }

            $this->cart->update(['session_id' => null]);
        } else {
            if ($sessionId === '') {
                // No session yet (CLI / early request) — a transient cart.
                return $this->cart = new Cart;
            }

            $this->cart = Cart::firstOrCreate(['session_id' => $sessionId]);
        }

        return $this->cart;
    }

    /** Merge a guest cart into the user's cart, summing quantities. */
    private function merge(Cart $source, Cart $target): void
    {
        DB::transaction(function () use ($source, $target) {
            foreach ($source->items as $item) {
                $existing = $target->items()
                    ->where('product_id', $item->product_id)
                    ->where('variant_id', $item->variant_id)
                    ->first();

                if ($existing !== null) {
                    $existing->update([
                        'quantity' => min(self::MAX_QUANTITY, $existing->quantity + $item->quantity),
                        'unit_price' => $this->currentPrice($item->product_id, $item->variant_id),
                    ]);
                } else {
                    $target->items()->create([
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'quantity' => $item->quantity,
                        'unit_price' => $this->currentPrice($item->product_id, $item->variant_id),
                    ]);
                }
            }
        });
    }

    /* ------------------------------------------------------------
       Mutations
       ------------------------------------------------------------ */

    /**
     * Add a product (optionally a specific variant) to the cart.
     *
     * @return array{success: bool, message: string, quantity?: int}
     */
    public function add(Product $product, ?int $variantId = null, int $quantity = 1): array
    {
        $quantity = max(1, min(self::MAX_QUANTITY, $quantity));
        $cart = $this->cart();

        if ($cart->getKey() === null) {
            return ['success' => false, 'message' => 'سبد خرید در دسترس نیست. لطفاً صفحه را تازه‌سازی کنید.'];
        }

        $variant = $this->resolveVariant($product, $variantId);

        if ($variant instanceof ProductVariant === false && $variantId !== null) {
            return ['success' => false, 'message' => 'این تنوع در دسترس نیست.'];
        }

        $available = $this->inventory->availableFor($product, $variant instanceof ProductVariant ? $variant : null);

        if ($available <= 0) {
            return ['success' => false, 'message' => 'این کالا ناموجود است.'];
        }

        $existing = $cart->items()
            ->where('product_id', $product->id)
            ->where('variant_id', $variant instanceof ProductVariant ? $variant->id : null)
            ->first();

        $currentQuantity = $existing?->quantity ?? 0;

        if ($currentQuantity + $quantity > $available) {
            if ($currentQuantity >= $available) {
                return [
                    'success' => false,
                    'message' => 'بیش از '.$available.' عدد از این کالا در سبد شماست.',
                ];
            }

            $quantity = $available - $currentQuantity;
        }

        if ($existing !== null) {
            $existing->update([
                'quantity' => $currentQuantity + $quantity,
                'unit_price' => $this->currentPrice($product->id, $variant instanceof ProductVariant ? $variant->id : null),
            ]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'variant_id' => $variant instanceof ProductVariant ? $variant->id : null,
                'quantity' => $quantity,
                'unit_price' => $this->currentPrice($product->id, $variant instanceof ProductVariant ? $variant->id : null),
            ]);
        }

        return [
            'success' => true,
            'message' => 'به سبد خرید اضافه شد.',
            'quantity' => $this->count(),
        ];
    }

    /**
     * @return array{success: bool, message: string, quantity?: int, subtotal?: int}
     */
    public function updateQuantity(int $itemId, int $quantity): array
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return ['success' => false, 'message' => 'آیتم مورد نظر یافت نشد.'];
        }

        if ($quantity <= 0) {
            return $this->remove($itemId);
        }

        $quantity = min(self::MAX_QUANTITY, $quantity);
        $variant = $item->variant;
        $available = $this->inventory->availableFor($item->product, $variant);

        // Reserve what is already in the cart when clamping.
        if ($quantity > $available) {
            if ($available <= 0) {
                return $this->remove($itemId);
            }

            $quantity = $available;
        }

        $item->update([
            'quantity' => $quantity,
            'unit_price' => $this->currentPrice($item->product_id, $item->variant_id),
        ]);

        return [
            'success' => true,
            'message' => 'به‌روزرسانی شد.',
            'quantity' => $this->count(),
            'subtotal' => $this->subtotal(),
        ];
    }

    /** @return array{success: bool, message: string, quantity?: int, subtotal?: int} */
    public function remove(int $itemId): array
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return ['success' => false, 'message' => 'آیتم مورد نظر یافت نشد.'];
        }

        $item->delete();

        return [
            'success' => true,
            'message' => 'از سبد حذف شد.',
            'quantity' => $this->count(),
            'subtotal' => $this->subtotal(),
        ];
    }

    public function clear(): void
    {
        $cart = $this->cart();

        if ($cart->getKey() !== null) {
            $cart->items()->delete();
        }

        $this->cart = null;
    }

    /* ------------------------------------------------------------
       Reads
       ------------------------------------------------------------ */

    private function findItem(int $itemId): ?CartItem
    {
        $cart = $this->cart();

        if ($cart->getKey() === null) {
            return null;
        }

        return $cart->items()->whereKey($itemId)->first();
    }

    public function count(): int
    {
        $cart = $this->cart();

        if ($cart->getKey() === null) {
            return 0;
        }

        return (int) $cart->items()->sum('quantity');
    }

    public function subtotal(): int
    {
        $cart = $this->cart();

        if ($cart->getKey() === null) {
            return 0;
        }

        return (int) $cart->items()->get()->sum(fn (CartItem $item) => $item->lineTotal());
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    /** @return EloquentCollection<int, CartItem> */
    public function items()
    {
        $cart = $this->cart();

        if ($cart->getKey() === null) {
            return new EloquentCollection;
        }

        return $cart->enrichedItems()->get();
    }

    /**
     * Coupon preview for the cart drawer.
     *
     * @return array{discount: int, coupon: ?Coupon, error: ?string}
     */
    public function quoteCoupon(string $code): array
    {
        return $this->coupons->validate(
            code: $code,
            subtotal: $this->subtotal(),
            userId: auth()->id(),
            email: auth()->user()?->email,
            items: $this->items(),
        );
    }

    /* ------------------------------------------------------------
       Internals
       ------------------------------------------------------------ */

    /**
     * Pick the variant to add: an explicit selection, the only variant when
     * there is just one, or null for a variant-less product.
     */
    private function resolveVariant(Product $product, ?int $variantId): ProductVariant|false|null
    {
        if ($variantId !== null) {
            $variant = $product->variants()->whereKey($variantId)->where('is_active', true)->first();

            return $variant ?? false;
        }

        $variants = $product->activeVariants()->limit(2)->get();

        if ($variants->count() === 1) {
            return $variants->first();
        }

        if ($variants->count() > 1) {
            return false; // caller must choose
        }

        return null;
    }

    private function currentPrice(int $productId, ?int $variantId): int
    {
        $product = Product::query()->whereKey($productId)->first();

        if ($product === null) {
            return 0;
        }

        $variant = $variantId !== null
            ? $product->variants()->whereKey($variantId)->first()
            : null;

        return $product->priceFor($variant);
    }
}
