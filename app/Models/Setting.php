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
    public const PAYMENT_WALLET_PHONE_KEY = 'payment_wallet_phone';
    public const PAYMENT_WALLET_ACCOUNT_NAME_KEY = 'payment_wallet_account_name';
    public const STORE_OPEN_KEY = 'store_is_open';
    public const DELIVERY_ENABLED_KEY = 'delivery_enabled';
    public const DELIVERY_FEE_KEY = 'delivery_fee';
    public const MIN_DELIVERY_ORDER_KEY = 'min_delivery_order';
    public const NOTIFICATION_SOUND_ENABLED_KEY = 'notification_sound_enabled';
    public const DEFAULT_NOTIFICATION_SOUND_KEY = 'default_notification_sound';
    public const SITE_NAME_KEY = 'site_name';
    public const SITE_LOGO_KEY = 'site_logo_path';
    public const CONTACT_PHONE_KEY = 'contact_phone';
    public const CONTACT_EMAIL_KEY = 'contact_email';
    public const CONTACT_ADDRESS_KEY = 'contact_address';
    public const AUTH_OTP_ENABLED_KEY = 'auth_otp_enabled';
    public const RESERVATION_ENABLED_KEY = 'reservation_enabled';
    public const RESERVATION_DURATION_MINUTES_KEY = 'reservation_duration_minutes';
    public const RESERVATION_BUFFER_MINUTES_KEY = 'reservation_buffer_minutes';
    public const RESERVATION_DEPOSIT_MODE_KEY = 'reservation_deposit_mode';
    public const RESERVATION_DEPOSIT_AMOUNT_KEY = 'reservation_deposit_amount';
    public const RESERVATION_HOLD_EXPIRY_MINUTES_KEY = 'reservation_hold_expiry_minutes';
    public const RESERVATION_DEPOSIT_BILL_POLICY_KEY = 'reservation_deposit_bill_policy';
    public const RESERVATION_CANCELLATION_POLICY_KEY = 'reservation_cancellation_policy';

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

    public static function paymentWalletPhone(): ?string
    {
        return static::getValue(self::PAYMENT_WALLET_PHONE_KEY);
    }

    public static function paymentWalletAccountName(): ?string
    {
        return static::getValue(self::PAYMENT_WALLET_ACCOUNT_NAME_KEY);
    }

    public static function isStoreOpen(): bool
    {
        return static::getValue(self::STORE_OPEN_KEY, '1') === '1';
    }

    public static function isDeliveryEnabled(): bool
    {
        return static::getValue(self::DELIVERY_ENABLED_KEY, '1') === '1';
    }

    public static function isLoginOtpEnabled(): bool
    {
        return static::getValue(self::AUTH_OTP_ENABLED_KEY, '1') === '1';
    }

    public static function isReservationEnabled(): bool
    {
        return static::getValue(self::RESERVATION_ENABLED_KEY, '1') === '1';
    }

    public static function reservationDurationMinutes(): int
    {
        return max(30, min(360, (int) static::getValue(self::RESERVATION_DURATION_MINUTES_KEY, '90')));
    }

    public static function reservationBufferMinutes(): int
    {
        return max(0, min(120, (int) static::getValue(self::RESERVATION_BUFFER_MINUTES_KEY, '15')));
    }

    public static function reservationDepositAmount(): float
    {
        return max(0.0, (float) static::getValue(self::RESERVATION_DEPOSIT_AMOUNT_KEY, '10000'));
    }

    public static function reservationDepositMode(): string
    {
        $mode = (string) static::getValue(self::RESERVATION_DEPOSIT_MODE_KEY, 'fixed');

        return in_array($mode, ['none', 'fixed', 'per_guest', 'per_table'], true) ? $mode : 'fixed';
    }

    public static function calculateReservationDeposit(int $partySize, ?Table $table = null): float
    {
        $mode = static::reservationDepositMode();
        $base = static::reservationDepositAmount();

        return match ($mode) {
            'none' => 0.0,
            'per_guest' => round($base * max(1, $partySize), 2),
            'per_table' => ($table && $table->deposit_amount !== null)
                ? max(0.0, (float) $table->deposit_amount)
                : $base,
            default => $base,
        };
    }

    public static function reservationHoldExpiryMinutes(): int
    {
        return max(5, min(1440, (int) static::getValue(self::RESERVATION_HOLD_EXPIRY_MINUTES_KEY, '30')));
    }

    public static function reservationDepositBillPolicy(): string
    {
        $value = (string) static::getValue(self::RESERVATION_DEPOSIT_BILL_POLICY_KEY, 'deduct_from_final_bill');

        return in_array($value, ['deduct_from_final_bill', 'separate_fee'], true)
            ? $value
            : 'deduct_from_final_bill';
    }

    public static function reservationCancellationPolicy(): string
    {
        return (string) static::getValue(
            self::RESERVATION_CANCELLATION_POLICY_KEY,
            'Deposits are refundable if cancelled at least 2 hours before your booking time. No-shows forfeit the reservation deposit.'
        );
    }

    public static function deliveryFee(): float
    {
        return max(0.0, (float) static::getValue(self::DELIVERY_FEE_KEY, '0'));
    }

    public static function minDeliveryOrder(): float
    {
        return max(0.0, (float) static::getValue(self::MIN_DELIVERY_ORDER_KEY, '0'));
    }

    public static function notificationSoundEnabled(): bool
    {
        return static::getValue(self::NOTIFICATION_SOUND_ENABLED_KEY, '1') === '1';
    }

    public static function defaultNotificationSound(): ?string
    {
        $sounds = UserNotificationPreference::availableSounds();
        if ($sounds === []) {
            return null;
        }

        $configured = static::getValue(self::DEFAULT_NOTIFICATION_SOUND_KEY);
        $resolved = UserNotificationPreference::resolveSoundKey($configured, $sounds);
        if ($resolved !== null) {
            return $resolved;
        }

        if (isset($sounds['chime.wav'])) {
            return 'chime.wav';
        }

        return array_key_first($sounds);
    }

    public static function siteName(): string
    {
        return static::getValue(self::SITE_NAME_KEY, 'RestoMenu') ?: 'RestoMenu';
    }

    public static function siteLogoPath(): ?string
    {
        $configured = static::getValue(self::SITE_LOGO_KEY);

        return $configured && Storage::disk('public')->exists($configured)
            ? $configured
            : null;
    }

    public static function siteLogoUrl(): ?string
    {
        $path = static::siteLogoPath();

        return $path ? asset('storage/'.ltrim($path, '/')) : null;
    }

    public static function contactPhone(): ?string
    {
        return static::getValue(self::CONTACT_PHONE_KEY);
    }

    public static function contactEmail(): ?string
    {
        return static::getValue(self::CONTACT_EMAIL_KEY);
    }

    public static function contactAddress(): ?string
    {
        return static::getValue(self::CONTACT_ADDRESS_KEY);
    }
}
