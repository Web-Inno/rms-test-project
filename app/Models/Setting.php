<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const PAYMENT_QR_KEY = 'payment_qr_path';
    public const DEFAULT_PAYMENT_QR_PATH = 'payment-qr/mmqr.png';
    public const STORE_OPEN_KEY = 'store_is_open';
    public const DELIVERY_FEE_KEY = 'delivery_fee';
    public const MIN_DELIVERY_ORDER_KEY = 'min_delivery_order';

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        $value = static::query()->where('key', $key)->value('value');

        return $value !== null && $value !== '' ? $value : $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    public static function paymentQrPath(): ?string
    {
        $configured = static::getValue(self::PAYMENT_QR_KEY);

        if ($configured && Storage::disk('public')->exists($configured)) {
            return $configured;
        }

        if (Storage::disk('public')->exists(self::DEFAULT_PAYMENT_QR_PATH)) {
            return self::DEFAULT_PAYMENT_QR_PATH;
        }

        return null;
    }

    public static function paymentQrUrl(): ?string
    {
        $path = static::paymentQrPath();

        return $path ? asset('storage/'.ltrim($path, '/')) : null;
    }

    public static function isStoreOpen(): bool
    {
        return static::getValue(self::STORE_OPEN_KEY, '1') === '1';
    }

    public static function deliveryFee(): float
    {
        return max(0.0, (float) static::getValue(self::DELIVERY_FEE_KEY, '0'));
    }

    public static function minDeliveryOrder(): float
    {
        return max(0.0, (float) static::getValue(self::MIN_DELIVERY_ORDER_KEY, '0'));
    }
}
