<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'price', 'category', 'is_available', 'stock_quantity', 'image_url'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_available' => 'boolean', 'stock_quantity' => 'integer'];
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
