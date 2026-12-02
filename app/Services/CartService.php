<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Server-authoritative shopping cart.
 *
 * Prices are always re-read from the database on write and again at checkout
 * — the value stored on the cart line is a convenience for display only, never
 * a source of truth. Stock is enforced here so a client cannot oversell.
 *
 * A line may be a bare frame or a frame configured with prescription lenses.
 * The lens configuration is priced by LensService and snapshotted onto the
 * line; configuration_hash keeps different lens choices of the same frame in
 * separate lines.
 */
class CartService
{
    /** Highest quantity a single line may reach. */
    public const MAX_QUANTITY = 20;

    private ?Cart $cart = null;

    public function __construct(
        private readonly InventoryService $inventory,
        private readonly CouponService $coupons,
        private readonly LensService $lenses,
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
                    ->where('configuration_hash', $item->configuration_hash ?? '')
                    ->first();

                $lensTotal = $this->lenses->totalForIds(
                    $item->lens_type_id,
                    $item->lens_material_id,
                    $item->coatingIds(),
                );

                if ($existing !== null) {
                    $existing->update([
                        'quantity' => min(self::MAX_QUANTITY, $existing->quantity + $item->quantity),
                        'unit_price' => $this->currentPrice($item->product_id, $item->variant_id, $lensTotal),
                    ]);
                } else {
                    $target->items()->create([
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'quantity' => $item->quantity,
                        'unit_price' => $this->currentPrice($item->product_id, $item->variant_id, $lensTotal),
                        'lens_type_id' => $item->lens_type_id,
                        'lens_material_id' => $item->lens_material_id,
                        'lens_coatings' => $item->lens_coatings,
                        'prescription_data' => $item->prescription_data,
                        'prescription_id' => $item->prescription_id,
                        'configuration' => $item->configuration,
                        'configuration_hash' => $item->configuration_hash ?? '',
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
        return $this->addLine($product, $variantId, $quantity, null, null);
    }

    /**
     * Add a frame bundled with a prescription lens package as one line.
     *
     * @param  array{type_id: int|string, material_id?: int|string|null, coating_ids?: array<int, int|string>}  $selection
     * @param  array<string, mixed>|null  $prescription
     * @return array{success: bool, message: string, quantity?: int}
     */
    public function addConfigured(
        Product $product,
        ?int $variantId,
        int $quantity,
        array $selection,
        ?array $prescription,
    ): array {
        return $this->addLine($product, $variantId, $quantity, $selection, $prescription);
    }

    /**
     * Replace the lens configuration of an existing line (and its quantity).
     *
     * @param  array{type_id: int|string, material_id?: int|string|null, coating_ids?: array<int, int|string>}  $selection
     * @param  array<string, mixed>|null  $prescription
     * @return array{success: bool, message: string, quantity?: int, subtotal?: int}
     */
    public function reconfigure(int $itemId, array $selection, ?array $prescription, int $quantity): array
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return ['success' => false, 'message' => 'آیتم مورد نظر یافت نشد.'];
        }

        if ($quantity <= 0) {
            return $this->remove($itemId);
        }

        $quantity = min(self::MAX_QUANTITY, max(1, $quantity));
        $product = $item->product;

        if ($product === null || ! $product->is_active) {
            return ['success' => false, 'message' => 'این محصول در دسترس نیست.'];
        }

        $variant = $item->variant;
        $available = $this->inventory->availableFor($product, $variant);

        if ($available < $quantity) {
            return [
                'success' => false,
                'message' => $available <= 0
                    ? 'این کالا ناموجود است.'
                    : 'فقط '.$available.' عدد از این کالا موجود است.',
            ];
        }

        try {
            $resolved = $this->lenses->resolveSelection($selection);
        } catch (InvalidArgumentException $exception) {
            return ['success' => false, 'message' => $exception->getMessage()];
        }

        $configuration = $this->lenses->buildConfiguration(
            $product,
            $variant,
            $resolved,
            $prescription,
            $quantity,
        );

        $item->update([
            'quantity' => $quantity,
            'unit_price' => $configuration['pricing']['unit_total'],
            'lens_type_id' => $resolved['type']->id,
            'lens_material_id' => $resolved['material']?->id,
            'lens_coatings' => $resolved['coatings']->pluck('id')->values()->all(),
            'prescription_data' => $configuration['prescription'],
            'prescription_id' => data_get($configuration, 'prescription.prescription_id'),
            'configuration' => $configuration,
            'configuration_hash' => $this->lenses->configurationHash($resolved, $prescription),
        ]);

        return [
            'success' => true,
            'message' => 'پیکربندی عدسی و نسخه به‌روزرسانی شد.',
            'quantity' => $this->count(),
            'subtotal' => $this->subtotal(),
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
            'unit_price' => $this->lineUnitPrice($item),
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

    /**
     * Current frame + lens price of a line, re-read from the catalogue.
     * Used by checkout so a stored cart price can never be trusted.
     */
    public function lineUnitPrice(CartItem $item): int
    {
        $product = $item->product ?? Product::query()->whereKey($item->product_id)->first();

        if ($product === null) {
            return 0;
        }

        $lensTotal = $this->lenses->totalForIds(
            $item->lens_type_id,
            $item->lens_material_id,
            $item->coatingIds(),
        );

        return $product->priceFor($item->variant) + $lensTotal;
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
     * @param  array{type_id: int|string, material_id?: int|string|null, coating_ids?: array<int, int|string>}|null  $selection
     * @param  array<string, mixed>|null  $prescription
     * @return array{success: bool, message: string, quantity?: int}
     */
    private function addLine(
        Product $product,
        ?int $variantId,
        int $quantity,
        ?array $selection,
        ?array $prescription,
    ): array {
        $quantity = max(1, min(self::MAX_QUANTITY, $quantity));
        $cart = $this->cart();

        if ($cart->getKey() === null) {
            return ['success' => false, 'message' => 'سبد خرید در دسترس نیست. لطفاً صفحه را تازه‌سازی کنید.'];
        }

        $variant = $this->resolveVariant($product, $variantId);

        if ($variant instanceof ProductVariant === false && $variantId !== null) {
            return ['success' => false, 'message' => 'این تنوع در دسترس نیست.'];
        }

        if ($variant === false) {
            return ['success' => false, 'message' => 'لطفاً رنگ/تنوع را انتخاب کنید.'];
        }

        $available = $this->inventory->availableFor($product, $variant instanceof ProductVariant ? $variant : null);

        if ($available <= 0) {
            return ['success' => false, 'message' => 'این کالا ناموجود است.'];
        }

        $resolved = null;
        $configuration = null;
        $hash = '';
        $lensTotal = 0;

        if ($selection !== null) {
            try {
                $resolved = $this->lenses->resolveSelection($selection);
            } catch (InvalidArgumentException $exception) {
                return ['success' => false, 'message' => $exception->getMessage()];
            }

            $normalizedPrescription = $this->lenses->normalizePrescription($prescription);

            $configuration = $this->lenses->buildConfiguration(
                $product,
                $variant instanceof ProductVariant ? $variant : null,
                $resolved,
                $normalizedPrescription,
                $quantity,
            );

            $hash = $this->lenses->configurationHash($resolved, $normalizedPrescription);
            $lensTotal = $configuration['pricing']['lens_unit'];
        }

        $unitPrice = $product->priceFor($variant instanceof ProductVariant ? $variant : null) + $lensTotal;

        $existing = $cart->items()
            ->where('product_id', $product->id)
            ->where('variant_id', $variant instanceof ProductVariant ? $variant->id : null)
            ->where('configuration_hash', $hash)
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

        $lensType = $resolved['type'] ?? null;
        $lensMaterial = $resolved['material'] ?? null;

        $attributes = [
            'quantity' => $currentQuantity + $quantity,
            'unit_price' => $unitPrice,
            'lens_type_id' => $lensType?->id,
            'lens_material_id' => $lensMaterial?->id,
            'lens_coatings' => $resolved !== null ? $resolved['coatings']->pluck('id')->values()->all() : null,
            'prescription_data' => $configuration['prescription'] ?? null,
            'prescription_id' => data_get($configuration, 'prescription.prescription_id'),
            'configuration' => $configuration,
            'configuration_hash' => $hash,
        ];

        if ($existing !== null) {
            $existing->update($attributes);
        } else {
            $cart->items()->create($attributes + [
                'product_id' => $product->id,
                'variant_id' => $variant instanceof ProductVariant ? $variant->id : null,
            ]);
        }

        return [
            'success' => true,
            'message' => 'به سبد خرید اضافه شد.',
            'quantity' => $this->count(),
        ];
    }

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

    private function currentPrice(int $productId, ?int $variantId, int $lensTotal = 0): int
    {
        $product = Product::query()->whereKey($productId)->first();

        if ($product === null) {
            return 0;
        }

        $variant = $variantId !== null
            ? $product->variants()->whereKey($variantId)->first()
            : null;

        return $product->priceFor($variant) + $lensTotal;
    }
}
