<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Reservation extends Model
{
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_SEATED = 'seated';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_NO_SHOW = 'no_show';

    public const DEPOSIT_NOT_REQUIRED = 'not_required';
    public const DEPOSIT_UNPAID = 'unpaid';
    public const DEPOSIT_PENDING_REVIEW = 'pending_review';
    public const DEPOSIT_PAID = 'paid';
    public const DEPOSIT_REJECTED = 'rejected';
    public const DEPOSIT_REFUND_PENDING = 'refund_pending';
    public const DEPOSIT_REFUNDED = 'refunded';
    public const DEPOSIT_PARTIALLY_REFUNDED = 'partially_refunded';

    public const BLOCKING_STATUSES = [
        self::STATUS_PENDING_REVIEW,
        self::STATUS_CONFIRMED,
        self::STATUS_SEATED,
    ];

    protected $fillable = [
        'booking_reference',
        'access_token',
        'qr_token',
        'table_id',
        'table_session_id',
        'deposit_rule_id',
        'deposit_rule_label',
        'customer_name',
        'customer_phone',
        'party_size',
        'reservation_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'buffer_minutes',
        'status',
        'deposit_amount',
        'deposit_paid_amount',
        'deposit_status',
        'deposit_payment_verified_at',
        'deposit_payment_verified_by',
        'payment_method',
        'payment_reference',
        'payment_proof_path',
        'rejection_reason',
        'hold_expires_at',
        'reviewed_by',
        'reviewed_at',
        'checked_in_by',
        'checked_in_at',
        'refunded_by',
        'refunded_at',
        'deposit_refunded_amount',
        'refund_notes',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'party_size' => 'integer',
            'reservation_date' => 'date',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'duration_minutes' => 'integer',
            'buffer_minutes' => 'integer',
            'deposit_amount' => 'decimal:2',
            'deposit_paid_amount' => 'decimal:2',
            'deposit_payment_verified_at' => 'datetime',
            'hold_expires_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'refunded_at' => 'datetime',
            'deposit_refunded_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Reservation $reservation) {
            $reservation->access_token ??= Str::random(48);
            $reservation->booking_reference ??= static::generateBookingReference();
        });
    }

    public static function generateBookingReference(): string
    {
        do {
            $candidate = 'RES-'.strtoupper(Str::random(6));
        } while (static::where('booking_reference', $candidate)->exists());

        return $candidate;
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class);
    }

    public function tables(): BelongsToMany
    {
        return $this->belongsToMany(Table::class, 'reservation_tables')->withTimestamps();
    }

    public function mealVouchers()
    {
        return $this->hasMany(CustomerCoupon::class, 'reservation_id');
    }

    public function tablesLabel(): string
    {
        $assigned = $this->relationLoaded('tables')
            ? $this->tables
            : $this->tables()->get();

        if ($assigned->isNotEmpty()) {
            $names = $assigned
                ->sortBy(fn (Table $t) => [is_numeric($t->name) ? 0 : 1, (int) $t->name, $t->name])
                ->pluck('name')
                ->all();

            return count($names) === 1
                ? 'Table '.$names[0]
                : 'Tables '.implode(', ', $names);
        }

        $primaryTable = $this->getRelationValue('table');

        return $primaryTable?->name ? 'Table '.$primaryTable->name : '—';
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    public function depositRule(): BelongsTo
    {
        return $this->belongsTo(ReservationDepositRule::class, 'deposit_rule_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function refundedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function depositPaymentVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deposit_payment_verified_by');
    }

    public function hasValidQrToken(): bool
    {
        return filled($this->qr_token)
            && in_array($this->status, [self::STATUS_CONFIRMED, self::STATUS_SEATED], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_REVIEW => 'Awaiting Deposit Review',
            self::STATUS_CONFIRMED => 'Confirmed',
            self::STATUS_SEATED => 'Arrived / Seated',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_EXPIRED => 'Hold Expired',
            self::STATUS_NO_SHOW => 'No-Show',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function depositStatusLabel(): string
    {
        return match ($this->deposit_status) {
            self::DEPOSIT_NOT_REQUIRED => 'No Deposit Required',
            self::DEPOSIT_UNPAID => 'Unpaid',
            self::DEPOSIT_PENDING_REVIEW => 'Pending Review',
            self::DEPOSIT_PAID => 'Verified / Paid',
            self::DEPOSIT_REJECTED => 'Rejected',
            self::DEPOSIT_REFUND_PENDING => 'Refund Pending',
            self::DEPOSIT_REFUNDED => 'Refunded',
            self::DEPOSIT_PARTIALLY_REFUNDED => 'Partially Refunded',
            default => ucfirst(str_replace('_', ' ', (string) $this->deposit_status)),
        };
    }
}
