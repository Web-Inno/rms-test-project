<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentReceipt extends Model
{
    protected $fillable = [
        'order_id',
        'table_session_id',
        'receipt_number',
        'order_number',
        'payment_method',
        'payment_reference',
        'collection_point',
        'items_subtotal',
        'discount_amount',
        'delivery_fee',
        'tax_rate',
        'tax_amount',
        'total_paid',
        'items_snapshot',
        'issued_by',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'items_subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'items_snapshot' => 'array',
            'issued_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
