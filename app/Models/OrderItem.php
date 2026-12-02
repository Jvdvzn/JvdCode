<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable snapshot of a purchased line. Name, SKU, image and unit price are
 * copied at checkout so historical orders never drift with the catalogue.
 * The frame + lens + prescription configuration is stored alongside.
 */
class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'product_id', 'variant_id', 'product_name',
        'variant_name', 'sku', 'image', 'configuration',
        'unit_price', 'quantity', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'line_total' => 'integer',
            'configuration' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function hasConfiguration(): bool
    {
        return is_array($this->configuration) && $this->configuration !== [];
    }

    public function displayName(): string
    {
        return $this->variant_name
            ? $this->product_name.' — '.$this->variant_name
            : $this->product_name;
    }
}
