<?php

namespace App\Models;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

class Table extends Model
{
    protected $fillable = ['name', 'capacity', 'status'];
    protected $appends = ['menu_url', 'qr_url'];
    protected $hidden = ['qr_code_path'];

    protected static function booted(): void
    {
        static::creating(function (Table $table) {
            $table->public_token ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_token';
    }

    public function getMenuUrlAttribute(): string
    {
        return route('guest.menu', $this->public_token);
    }

    public function getQrUrlAttribute(): string
    {
        return $this->qr_code_url ?? route('tables.qr', $this->public_token);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function sessions()
    {
        return $this->hasMany(TableSession::class);
    }

    public function activeSession()
    {
        return $this->hasOne(TableSession::class)->where('status', 'active')->latestOfMany('id');
    }
}
