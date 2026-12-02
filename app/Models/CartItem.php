<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id', 'product_id', 'variant_id', 'quantity', 'unit_price',
        'lens_type_id', 'lens_material_id', 'lens_coatings', 'prescription_data',
        'prescription_id', 'configuration', 'configuration_hash',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'lens_type_id' => 'integer',
            'lens_material_id' => 'integer',
            'lens_coatings' => 'array',
            'prescription_data' => 'array',
            'configuration' => 'array',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function lensType(): BelongsTo
    {
        return $this->belongsTo(LensOption::class, 'lens_type_id');
    }

    public function lensMaterial(): BelongsTo
    {
        return $this->belongsTo(LensOption::class, 'lens_material_id');
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function lineTotal(): int
    {
        return $this->unit_price * $this->quantity;
    }

    /** True when this line carries a prescription lens package. */
    public function hasLenses(): bool
    {
        return $this->lens_type_id !== null;
    }

    /** True when a frame + lens snapshot has been captured on this line. */
    public function hasConfiguration(): bool
    {
        return is_array($this->configuration) && $this->configuration !== [];
    }

    /** @return array<int, int> */
    public function coatingIds(): array
    {
        return collect($this->lens_coatings ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->values()
            ->all();
    }

    /** Highest quantity this line may currently reach, respecting stock. */
    public function maxQuantity(): int
    {
        return $this->variant_id !== null
            ? (int) $this->variant?->stock
            : (int) $this->product?->stock;
    }
}
