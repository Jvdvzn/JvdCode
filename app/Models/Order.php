<?php

namespace App\Models;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'number', 'user_id', 'email', 'phone', 'status', 'payment_status',
        'fulfillment_status', 'subtotal', 'discount_total', 'shipping_total',
        'grand_total', 'coupon_id', 'coupon_code', 'shipping_method',
        'customer_note', 'internal_note', 'tracking_number',
        'paid_at', 'shipped_at', 'delivered_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'fulfillment_status' => FulfillmentStatus::class,
            'subtotal' => 'integer',
            'discount_total' => 'integer',
            'shipping_total' => 'integer',
            'grand_total' => 'integer',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(OrderAddress::class);
    }

    public function shippingAddress(): HasOne
    {
        return $this->hasOne(OrderAddress::class)->where('type', 'shipping');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function latestPayment()
    {
        return $this->payments()->latest('id')->first();
    }

    public function paidPayment()
    {
        return $this->payments()->where('status', PaymentStatus::Paid->value)->latest('id')->first();
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function scopeRecent($query, int $limit = 10)
    {
        return $query->latest('id')->limit($limit);
    }

    public function itemCount(): int
    {
        return (int) $this->items()->sum('quantity');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    public function canBeCancelled(): bool
    {
        return $this->status->canTransitionTo(OrderStatus::Cancelled);
    }

    /** Human-facing short number used in emails and the account area. */
    public function shortNumber(): string
    {
        return '#'.$this->number;
    }

    public static function generateNumber(): string
    {
        // AK-YYMMDD-XXXX — readable, sortable, collision-resistant enough.
        $prefix = 'AK-'.now()->format('ymd').'-';

        do {
            $number = $prefix.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (static::where('number', $number)->exists());

        return $number;
    }
}
