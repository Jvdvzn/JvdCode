<?php

namespace App\Models;

use App\Enums\CouponType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'description', 'type', 'value', 'min_order_amount',
        'max_discount_amount', 'usage_limit', 'per_user_limit',
        'starts_at', 'ends_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'integer',
            'min_order_amount' => 'integer',
            'max_discount_amount' => 'integer',
            'usage_limit' => 'integer',
            'per_user_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'coupon_products');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'coupon_categories');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function scopeCurrentlyActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }

    public function isRedeemable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->isPast()) {
            return false;
        }

        if ($this->usage_limit !== null && $this->usages()->count() >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    public function timesUsedBy(?int $userId, ?string $email): int
    {
        return $this->usages()
            ->where(function ($q) use ($userId, $email) {
                if ($userId !== null) {
                    $q->where('user_id', $userId);
                } elseif ($email !== null) {
                    $q->where('email', $email);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->count();
    }

    /**
     * Discount applied to a basket subtotal of $subtotal.
     * Returns the amount to subtract, never negative, never above the subtotal.
     */
    public function discountFor(int $subtotal): int
    {
        if ($subtotal < $this->min_order_amount) {
            return 0;
        }

        $discount = match ($this->type) {
            CouponType::Percentage => (int) floor($subtotal * $this->value / 100),
            CouponType::Fixed => $this->value,
        };

        if ($this->max_discount_amount !== null) {
            $discount = min($discount, $this->max_discount_amount);
        }

        return max(0, min($discount, $subtotal));
    }

    public function isRestricted(): bool
    {
        return $this->products()->exists() || $this->categories()->exists();
    }
}
