<?php

namespace App\Observers;

use App\Models\Product;
use App\Support\Persian;

/**
 * Keeps products.search_text in step with the catalogue.
 *
 * The haystack is a Persian-normalised concatenation of every field a customer
 * might search by. Doing the folding at write time (rather than per query)
 * means the index stays a plain B-tree and search never pays for on-the-fly
 * normalisation across the whole table.
 */
class ProductObserver
{
    public function saving(Product $product): void
    {
        $product->search_text = $this->buildSearchText($product);
    }

    private function buildSearchText(Product $product): string
    {
        $parts = [
            $product->name,
            $product->sku,
            $product->short_description,
            $product->frame_shape,
            $product->frame_material,
            $product->lens_type,
            $product->brand?->name,
            $product->category?->name,
            $product->collection?->name,
        ];

        // Variant SKUs and names are searchable too.
        foreach ($product->variants as $variant) {
            $parts[] = $variant->sku;
            $parts[] = $variant->name;
            $parts[] = $variant->barcode;
        }

        $joined = implode(' ', array_filter($parts, fn ($part) => filled($part)));

        // Store both the folded form and the raw text so Latin brand names
        // match case-insensitively without a second index.
        $folded = Persian::normalize($joined);

        return mb_strtolower(trim($joined.' '.$folded));
    }
}
