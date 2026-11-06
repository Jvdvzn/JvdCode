<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'sku', 'name', 'price', 'compare_at_price',
        'barcode', 'stock', 'is_active', 'position',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(ProductAttributeValue::class, 'product_variant_attribute_values', 'variant_id', 'attribute_value_id');
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'variant_id');
    }

    public function effectivePrice(): int
    {
        return $this->price ?? $this->product?->price ?? 0;
    }

    public function effectiveCompareAtPrice(): ?int
    {
        return $this->compare_at_price ?? $this->product?->compare_at_price;
    }

    public function isInStock(): bool
    {
        return $this->stock > 0;
    }

    /** Colour chip for this variant, if any of its values carries a hex. */
    public function colorHex(): ?string
    {
        return $this->attributeValues()->whereNotNull('color_hex')->value('color_hex');
    }

    /**
     * A stable, human-readable descriptor assembled from its attributes,
     * e.g. "مشکی / ۵۲".
     */
    public function descriptor(): string
    {
        if ($this->name) {
            return $this->name;
        }

        return $this->attributeValues()
            ->with('attribute')
            ->get()
            ->sortBy('attribute.position')
            ->pluck('value')
            ->implode(' / ');
    }
}
