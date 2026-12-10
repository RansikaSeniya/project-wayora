<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'order_number',
    'parent_name',
    'email',
    'pet_name',
    'pet_type',
    'phone',
    'address',
    'instructions',
    'delivery_day',
    'delivery_slot',
    'frequency',
    'payment_method',
    'subtotal',
    'discount_amount',
    'shipping_fee',
    'total_amount',
    'status',
    'chilled_temp',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'subtotal' => 'float',
            'discount_amount' => 'float',
            'shipping_fee' => 'float',
            'total_amount' => 'float',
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
}
