<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Services\LoyaltyService;

class Order extends Model
{
    protected $fillable = [
        'table_id',
        'customer_id',
        'order_type',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'order_number',
        'status',
        'subtotal',
        'delivery_fee',
        'payment_method',
        'payment_status',
        'payment_reference',
        'payment_proof_path',
        'rejection_reason',
        'payment_reviewed_at',
        'notes',
        'items_subtotal',
        'discount_amount',
        'customer_coupon_id',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'payment_reviewed_at' => 'datetime',
            'loyalty_processed_at' => 'datetime',
            'items_subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
        ];
    }

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    protected static function booted(): void
    {
        static::updated(function (Order $order) {

            if ($order->wasChanged(['status', 'payment_status'])) {
                app(LoyaltyService::class)
                    ->processCompletedOrder($order);
            }
        });
    }

    public function customerCoupon(): BelongsTo
{
    return $this->belongsTo(CustomerCoupon::class);
}

public function promotionRedemption(): HasOne
{
    return $this->hasOne(PromotionRedemption::class);
}
}
