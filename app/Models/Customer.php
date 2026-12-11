<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function loyalty(): HasOne
    {
        return $this->hasOne(CustomerLoyalty::class);
    }
    public function coupons(): HasMany
    {
        return $this->hasMany(CustomerCoupon::class);
    }
}
