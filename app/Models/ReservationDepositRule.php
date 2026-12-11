<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReservationDepositRule extends Model
{
    protected $fillable = [
        'label',
        'min_party_size',
        'max_party_size',
        'duration_minutes',
        'deposit_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_party_size' => 'integer',
            'max_party_size' => 'integer',
            'duration_minutes' => 'integer',
            'deposit_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'deposit_rule_id');
    }

    public function displayLabel(): string
    {
        if (filled($this->label)) {
            return $this->label;
        }

        $partyRange = $this->min_party_size === $this->max_party_size
            ? "{$this->min_party_size} guests"
            : "{$this->min_party_size}–{$this->max_party_size} guests";

        return "{$partyRange} · {$this->duration_minutes} min";
    }

    /**
     * Check whether an active rule overlaps with the given party-size range & duration.
     */
    public static function hasActiveOverlap(
        int $minPartySize,
        int $maxPartySize,
        int $durationMinutes,
        ?int $ignoreRuleId = null,
    ): bool {
        return static::query()
            ->active()
            ->where('duration_minutes', $durationMinutes)
            ->where('min_party_size', '<=', $maxPartySize)
            ->where('max_party_size', '>=', $minPartySize)
            ->when($ignoreRuleId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreRuleId))
            ->exists();
    }

    /**
     * Match exactly one active rule for the given party size and duration.
     *
     * @return array{rule: ?self, error: ?string}
     */
    public static function matchSingleRule(int $partySize, int $durationMinutes): array
    {
        $matches = static::query()
            ->active()
            ->where('duration_minutes', $durationMinutes)
            ->where('min_party_size', '<=', $partySize)
            ->where('max_party_size', '>=', $partySize)
            ->get();

        if ($matches->count() === 1) {
            return ['rule' => $matches->first(), 'error' => null];
        }

        if ($matches->count() > 1) {
            return [
                'rule' => null,
                'error' => 'Multiple deposit rules matched this party size and duration. Please contact the restaurant to complete your booking.',
            ];
        }

        return [
            'rule' => null,
            'error' => 'Online booking is unavailable for this party size and duration because no deposit rule is configured. Please contact the restaurant directly.',
        ];
    }
}
