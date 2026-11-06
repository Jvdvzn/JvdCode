<?php

namespace App\Observers;

use App\Models\ProductVariant;

/**
 * Variant SKUs and names belong in products.search_text, so any variant write
 * must re-run the parent product's saving hook. Touching the parent also keeps
 * updated_at honest for cache invalidation.
 */
class ProductVariantObserver
{
    public function created(ProductVariant $variant): void
    {
        $this->reindexParent($variant);
    }

    public function updated(ProductVariant $variant): void
    {
        $this->reindexParent($variant);
    }

    public function deleted(ProductVariant $variant): void
    {
        $this->reindexParent($variant);
    }

    private function reindexParent(ProductVariant $variant): void
    {
        $product = $variant->product;

        if ($product !== null) {
            // save() re-fires ProductObserver::saving with fresh relations.
            $product->save();
        }
    }
}
