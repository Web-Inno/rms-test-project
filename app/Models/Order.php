<?php

namespace App\Models;

use App\Services\LoyaltyService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        // Table and delivery information
        'table_id',
        'table_session_id',
        'delivery_area_id',
        'delivery_area_name',

        // Customer information
        'customer_id',
        'customer_name',
        'customer_phone',

        // Order information
        'order_type',
        'delivery_address',
        'order_number',
        'status',
        'subtotal',
        'items_subtotal',
        'discount_amount',
        'delivery_fee',
        'tax_rate',
        'tax_amount',

        // Payment information
        'payment_method',
        'payment_status',
        'payment_reference',
        'payment_proof_path',
        'rejection_reason',
        'payment_reviewed_at',
        'payment_reviewed_by',

        // Cash collection information
        'cash_collected_by',
        'cash_collected_at',
        'cash_collection_point',

        // Inventory information
        'stock_restored_at',

        // Coupon and additional information
        'customer_coupon_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'items_subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',

            'payment_reviewed_at' => 'datetime',
            'cash_collected_at' => 'datetime',
            'stock_restored_at' => 'datetime',

            'loyalty_processed_at' => 'datetime',
            'loyalty_reversed_at' => 'datetime',
        ];
    }

    /**
     * Order belongs to a table.
     */
    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    /**
     * Order belongs to a dining session.
     */
    public function session()
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    /**
     * Order belongs to a delivery area.
     */
    public function deliveryArea()
    {
        return $this->belongsTo(DeliveryArea::class, 'delivery_area_id');
    }

    /**
     * User who reviewed the payment.
     */
    public function paymentReviewer()
    {
        return $this->belongsTo(User::class, 'payment_reviewed_by');
    }

    /**
     * User who collected the cash payment.
     */
    public function cashCollector()
    {
        return $this->belongsTo(User::class, 'cash_collected_by');
    }

    /**
     * Order has many items.
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Verified payment receipt / voucher for this order.
     */
    public function receipt(): HasOne
    {
        return $this->hasOne(PaymentReceipt::class);
    }

    /**
     * Order belongs to a CRM customer.
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Coupon used by this order.
     */
    public function customerCoupon(): BelongsTo
    {
        return $this->belongsTo(CustomerCoupon::class);
    }

    /**
     * Promotion redemption associated with this order.
     */
    public function promotionRedemption(): HasOne
    {
        return $this->hasOne(PromotionRedemption::class);
    }

    /**
     * Automatically synchronize loyalty when order status or payment changes.
     */
    protected static function booted(): void
    {
        static::updated(function (Order $order) {
            if ($order->wasChanged(['status', 'payment_status'])) {
                app(LoyaltyService::class)->syncOrder($order);
            }
        });
    }
}
