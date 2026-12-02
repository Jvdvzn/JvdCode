<?php

namespace App\Models;

use App\Enums\Gender;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'sku', 'category_id', 'brand_id', 'collection_id',
        'short_description', 'description', 'price', 'compare_at_price',
        'gender', 'frame_shape', 'frame_material', 'frame_color', 'frame_size', 'lens_type', 'usage_notes',
        'stock', 'low_stock_threshold', 'is_active', 'is_featured',
        'is_new', 'is_best_seller', 'rating_avg', 'rating_count',
        'sales_count', 'view_count', 'meta_title', 'meta_description',
        'search_text', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'stock' => 'integer',
            'low_stock_threshold' => 'integer',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
            'sales_count' => 'integer',
            'view_count' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_new' => 'boolean',
            'is_best_seller' => 'boolean',
            'gender' => Gender::class,
            'published_at' => 'datetime',
        ];
    }

    /* ------------------------------------------------------------
       Relations
       ------------------------------------------------------------ */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    /**
     * The image shown on cards. Declared as a relation (not a method returning a
     * model) so listings can eager load it and avoid an N+1 query per product.
     */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->orderByDesc('is_primary')->orderBy('position');
    }

    /** Public URL of the primary image, or a placeholder path when absent. */
    public function thumbnailUrl(): string
    {
        if ($this->relationLoaded('primaryImage')) {
            return $this->primaryImage?->url() ?? asset('images/placeholder-product.svg');
        }

        if ($this->relationLoaded('images')) {
            $image = $this->images->firstWhere('is_primary', true) ?? $this->images->first();

            return $image?->url() ?? asset('images/placeholder-product.svg');
        }

        return $this->primaryImage?->url() ?? asset('images/placeholder-product.svg');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position');
    }

    public function activeVariants()
    {
        return $this->variants()->where('is_active', true);
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class);
    }

    public function approvedReviews()
    {
        return $this->reviews()->where('status', 'approved');
    }

    public function related(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'related_products', 'product_id', 'related_product_id')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function faqs(): MorphMany
    {
        return $this->morphMany(Faq::class, 'faqable')->orderBy('position');
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    /* ------------------------------------------------------------
       Pricing
       ------------------------------------------------------------ */

    /** Price for a given variant, falling back to the product-level price. */
    public function priceFor(?ProductVariant $variant = null): int
    {
        return $variant?->price ?? $this->price;
    }

    public function compareAtPriceFor(?ProductVariant $variant = null): ?int
    {
        return $variant?->compare_at_price ?? $this->compare_at_price;
    }

    public function hasDiscount(?ProductVariant $variant = null): bool
    {
        $compare = $this->compareAtPriceFor($variant);

        return $compare !== null && $compare > $this->priceFor($variant);
    }

    /** Percentage saved, rounded for display. Returns 0 when not discounted. */
    public function discountPercent(?ProductVariant $variant = null): int
    {
        $compare = $this->compareAtPriceFor($variant);

        if ($compare === null || $compare <= 0 || $compare <= $this->priceFor($variant)) {
            return 0;
        }

        return (int) round((($compare - $this->priceFor($variant)) / $compare) * 100);
    }

    /* ------------------------------------------------------------
       Inventory
       ------------------------------------------------------------ */

    /**
     * On-hand units. When variants exist their stock is authoritative,
     * otherwise the product-level column is used.
     */
    public function totalStock(): int
    {
        $variants = $this->relationLoaded('variants')
            ? $this->variants->where('is_active', true)
            : $this->variants()->where('is_active', true)->get();

        // The product-level column is only authoritative while no active
        // variant exists; otherwise the variants carry the stock.
        if ($variants->isEmpty()) {
            return (int) $this->stock;
        }

        return (int) $variants->sum('stock');
    }

    public function isPurchasable(): bool
    {
        return $this->is_active
            && ($this->published_at === null || $this->published_at->lte(now()))
            && $this->totalStock() > 0;
    }

    public function isInStock(): bool
    {
        return $this->totalStock() > 0;
    }

    public function isLowStock(): bool
    {
        $stock = $this->totalStock();

        return $stock > 0 && $stock <= $this->low_stock_threshold;
    }

    /**
     * True when the product can be added to the cart without the customer
     * picking an option — i.e. it has no variants, or exactly one.
     */
    public function isQuickAddable(): bool
    {
        return $this->activeVariants()->count() <= 1;
    }

    /* ------------------------------------------------------------
       Discovery
       ------------------------------------------------------------ */

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeNewArrivals($query)
    {
        return $query->where('is_new', true);
    }

    public function scopeBestSellers($query)
    {
        return $query->where('is_best_seller', true);
    }

    public function scopeInStock($query)
    {
        return $query->where(function ($q) {
            $q->whereColumn('products.stock', '>', 0)
                ->orWhereHas('variants', fn ($v) => $v->where('is_active', true)->whereColumn('stock', '>', 0));
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function path(): string
    {
        return route('product.show', $this);
    }

    /** Search index refreshed whenever the product or its relations change. */
    public function buildSearchText(): string
    {
        $parts = [
            $this->name,
            $this->sku,
            $this->short_description,
            $this->brand?->name,
            $this->category?->name,
            $this->frame_shape,
            $this->frame_material,
            $this->lens_type,
        ];

        return implode(' ', array_filter($parts));
    }

    public function syncSearchText(): void
    {
        $text = $this->buildSearchText();

        if ($text !== (string) $this->search_text) {
            $this->timestamps = false;
            $this->forceFill(['search_text' => $text])->saveQuietly();
            $this->timestamps = true;
        }
    }

    public static function makeSlug(string $name): string
    {
        $slug = Str::slug($name);

        // Persian names slug to an empty string; fall back to a stable token.
        if ($slug === '') {
            $slug = 'p-'.Str::lower(Str::random(8));
        }

        $base = $slug;
        $suffix = 1;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
