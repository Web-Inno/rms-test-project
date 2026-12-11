<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerLoyalty extends Model
{
    protected $fillable = [
        'customer_id',
        'lifetime_spending',
        'lifetime_orders',
        'last_order_at',
    ];

    protected function casts(): array
    {
        return [
            'lifetime_spending' => 'decimal:2',
            'lifetime_orders' => 'integer',
            'last_order_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
