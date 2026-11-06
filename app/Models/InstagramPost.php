<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Admin-managed gallery entry. The storefront never scrapes Instagram —
 * the owner curates these rows (or an approved API integration fills them).
 */
class InstagramPost extends Model
{
    use HasFactory;

    protected $fillable = [
        'caption', 'image', 'url', 'product_id', 'position', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'position' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('position');
    }

    public function imageUrl(): string
    {
        if (str_starts_with($this->image, ['http://', 'https://', '/'])) {
            return $this->image;
        }

        return asset('storage/'.$this->image);
    }
}
