<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    protected $fillable = [
        'name',
        'description',
        'trigger_type',
        'target_spending',
        'discount_type',
        'discount_value',
        'minimum_order_amount',
        'maximum_discount',
        'coupon_validity_days',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'target_spending' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'minimum_order_amount' => 'decimal:2',
            'maximum_discount' => 'decimal:2',
            'coupon_validity_days' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(CustomerCoupon::class);
    }
}
