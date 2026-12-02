<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;

/**
 * Session-backed draft for the prescription glasses wizard.
 *
 * Keeping the draft in the session (rather than the URL) means the customer
 * can move between steps, refresh, or open the cart and come back without
 * losing their frame choice, lenses or prescription. A draft is scoped to one
 * product so two configurator tabs do not overwrite each other.
 */
class GlassesConfigurator
{
    private const PREFIX = 'glasses_configurator.';

    public function begin(
        Product $product,
        ?int $variantId,
        int $quantity,
        ?int $cartItemId = null,
    ): void {
        session()->put($this->key($product), [
            'product_id' => $product->id,
            'variant_id' => $variantId,
            'quantity' => max(1, min(CartService::MAX_QUANTITY, $quantity)),
            'lens_type_id' => null,
            'lens_material_id' => null,
            'coating_ids' => [],
            'prescription' => null,
            'cart_item_id' => $cartItemId,
            'started_at' => now()->getTimestamp(),
        ]);
    }

    /** @return array<string, mixed>|null */
    public function draft(Product $product): ?array
    {
        $draft = session($this->key($product));

        if (! is_array($draft) || (int) ($draft['product_id'] ?? 0) !== $product->id) {
            return null;
        }

        return $draft;
    }

    /**
     * Merge step data into the existing draft.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>|null
     */
    public function merge(Product $product, array $attributes): ?array
    {
        $draft = $this->draft($product);

        if ($draft === null) {
            return null;
        }

        $draft = array_merge($draft, $attributes);
        session()->put($this->key($product), $draft);

        return $draft;
    }

    public function forget(Product $product): void
    {
        session()->forget($this->key($product));
    }

    /**
     * Reopen the wizard from a cart line so its lenses or prescription can be
     * edited without losing the original frame and quantity.
     */
    public function resumeFromCartItem(Product $product, CartItem $item): void
    {
        $this->begin($product, $item->variant_id, $item->quantity, $item->id);

        $this->merge($product, [
            'lens_type_id' => $item->lens_type_id,
            'lens_material_id' => $item->lens_material_id,
            'coating_ids' => $item->coatingIds(),
            'prescription' => $item->prescription_data,
        ]);
    }

    /**
     * Submitted ids for LensService.
     *
     * @param  array<string, mixed>  $draft
     * @return array{type_id: int|null, material_id: int|null, coating_ids: array<int, int>}
     */
    public function selection(array $draft): array
    {
        return [
            'type_id' => isset($draft['lens_type_id']) ? (int) $draft['lens_type_id'] : null,
            'material_id' => isset($draft['lens_material_id']) ? (int) $draft['lens_material_id'] : null,
            'coating_ids' => collect($draft['coating_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all(),
        ];
    }

    private function key(Product $product): string
    {
        return self::PREFIX.$product->id;
    }
}
