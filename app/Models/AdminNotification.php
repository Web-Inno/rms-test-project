<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    protected $fillable = [
        'order_id',
        'event_type',
        'event_key',
        'title',
        'body',
        'url',
        'play_sound',
    ];

    protected function casts(): array
    {
        return [
            'play_sound' => 'boolean',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function reads()
    {
        return $this->hasMany(AdminNotificationRead::class, 'notification_id');
    }
}
