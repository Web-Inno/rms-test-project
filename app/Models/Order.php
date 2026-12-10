<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'table_id',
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
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'payment_reviewed_at' => 'datetime',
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
}
