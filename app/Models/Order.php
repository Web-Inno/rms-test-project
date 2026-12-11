<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'table_id',
        'table_session_id',
        'delivery_area_id',
        'delivery_area_name',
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
        'payment_reviewed_by',
        'cash_collected_by',
        'cash_collected_at',
        'cash_collection_point',
        'stock_restored_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'payment_reviewed_at' => 'datetime',
            'cash_collected_at' => 'datetime',
            'stock_restored_at' => 'datetime',
        ];
    }

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    public function session()
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    public function deliveryArea()
    {
        return $this->belongsTo(DeliveryArea::class, 'delivery_area_id');
    }

    public function paymentReviewer()
    {
        return $this->belongsTo(User::class, 'payment_reviewed_by');
    }

    public function cashCollector()
    {
        return $this->belongsTo(User::class, 'cash_collected_by');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
