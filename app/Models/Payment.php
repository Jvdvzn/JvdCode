<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'provider', 'status', 'amount', 'currency',
        'authority', 'ref_id', 'card_hash', 'card_pan',
        'raw_response', 'failure_reason', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class)->latest('id');
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::Paid;
    }

    public function maskedCard(): ?string
    {
        if ($this->card_pan === null) {
            return null;
        }

        $pan = preg_replace('/\D/', '', $this->card_pan);

        if ($pan === null || strlen($pan) < 6) {
            return $this->card_pan;
        }

        return substr($pan, 0, 6).'-'.substr($pan, -4);
    }
}
