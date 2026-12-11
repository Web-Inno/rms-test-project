<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Table;
use App\Models\TableBlock;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Collection;

class ReservationService
{
    /**
     * Expire pending reservation holds whose hold window has elapsed.
     */
    public function expireStaleHolds(): int
    {
        $expired = Reservation::query()
            ->where('status', Reservation::STATUS_PENDING_REVIEW)
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', now())
            ->lockForUpdate()
            ->get();

        foreach ($expired as $reservation) {
            $reservation->update([
                'status' => Reservation::STATUS_EXPIRED,
                'qr_token' => null,
            ]);
        }

        return $expired->count();
    }

    /**
     * Generate selectable 30-minute reservation time slots for a given date.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function timeSlotsForDate(string $date): array
    {
        try {
            $parsedDate = Carbon::parse($date)->startOfDay();
        } catch (\Throwable) {
            return [];
        }

        $now = now();
        $slots = [];
        $cursor = $parsedDate->copy()->setTime(10, 0);
        $lastSlot = $parsedDate->copy()->setTime(21, 0);

        while ($cursor->lte($lastSlot)) {
            if ($cursor->gt($now)) {
                $slots[] = [
                    'value' => $cursor->format('H:i'),
                    'label' => $cursor->format('g:i A'),
                ];
            }
            $cursor->addMinutes(30);
        }

        return $slots;
    }

    /**
     * Return all tables suitable for party size and free for [startTime, startTime + duration + buffer].
     */
    public function availableTables(
        int $partySize,
        CarbonInterface $startTime,
        int $durationMinutes,
        int $bufferMinutes,
        ?int $excludeReservationId = null,
    ): Collection {
        $this->expireStaleHolds();

        $tables = Table::query()
            ->where('capacity', '>=', $partySize)
            ->where('is_active', true)
            ->where('is_reservable', true)
            ->where('status', '!=', 'inactive')
            ->orderBy('capacity')
            ->orderByRaw('CAST(name AS UNSIGNED), name')
            ->get();

        return $tables->filter(fn (Table $table) => $this->isTableAvailable(
            $table,
            $startTime,
            $durationMinutes,
            $bufferMinutes,
            $excludeReservationId
        ))->values();
    }

    /**
     * Check whether a specific table is free for the full reservation period + buffer.
     */
    public function isTableAvailable(
        Table $table,
        CarbonInterface $startTime,
        int $durationMinutes,
        int $bufferMinutes,
        ?int $excludeReservationId = null,
    ): bool {
        if (! $table->is_active || ! $table->is_reservable || $table->status === 'inactive') {
            return false;
        }

        $newStart = Carbon::instance($startTime);
        $newEndWithBuffer = $newStart->copy()->addMinutes($durationMinutes + $bufferMinutes);

        $hasOverlappingBlock = TableBlock::query()
            ->where('table_id', $table->id)
            ->where('starts_at', '<', $newEndWithBuffer)
            ->where('ends_at', '>', $newStart)
            ->exists();

        if ($hasOverlappingBlock) {
            return false;
        }

        $blockingReservations = Reservation::query()
            ->where('table_id', $table->id)
            ->whereIn('status', Reservation::BLOCKING_STATUSES)
            ->when($excludeReservationId !== null, fn ($q) => $q->where('id', '!=', $excludeReservationId))
            ->where(function ($q) {
                $q->where('status', '!=', Reservation::STATUS_PENDING_REVIEW)
                    ->orWhereNull('hold_expires_at')
                    ->orWhere('hold_expires_at', '>', now());
            })
            ->get(['id', 'start_time', 'end_time', 'buffer_minutes']);

        foreach ($blockingReservations as $existing) {
            $existingStart = Carbon::instance($existing->start_time);
            $existingEndWithBuffer = Carbon::instance($existing->end_time)
                ->addMinutes((int) $existing->buffer_minutes);

            if ($existingStart->lt($newEndWithBuffer) && $existingEndWithBuffer->gt($newStart)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Generate a data URI PNG QR code for staff check-in (contains only the revocable token URL, no PII).
     */
    public function generateConfirmationQrDataUri(Reservation $reservation): ?string
    {
        if (! $reservation->hasValidQrToken()) {
            return null;
        }

        $checkInUrl = route('admin.reservations.checkin.scan', $reservation->qr_token);
        $qrCode = new QrCode(
            data: $checkInUrl,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 280,
            margin: 10,
        );

        return (new PngWriter)->write($qrCode)->getDataUri();
    }

    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }
}
