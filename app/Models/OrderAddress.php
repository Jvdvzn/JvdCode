<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderAddress extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'type', 'first_name', 'last_name', 'phone',
        'province', 'city', 'postal_code', 'address',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function oneLine(): string
    {
        return collect([$this->province, $this->city, $this->address])
            ->filter()
            ->implode('، ');
    }

    /** Same presentation contract as CustomerAddress, used by order views. */
    public function formatted(): string
    {
        return $this->oneLine();
    }

    /** Build an order address from a stored customer address. */
    public static function fromCustomerAddress(CustomerAddress $source): array
    {
        return [
            'first_name' => $source->first_name,
            'last_name' => $source->last_name,
            'phone' => $source->phone,
            'province' => $source->province,
            'city' => $source->city,
            'postal_code' => $source->postal_code,
            'address' => $source->address,
        ];
    }
}
