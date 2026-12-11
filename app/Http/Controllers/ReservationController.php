<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\Reservation;
use App\Models\ReservationDepositRule;
use App\Models\Setting;
use App\Models\Table;
use App\Services\ReservationService;
use App\Support\PublicStorageMirror;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function create(Request $request, ReservationService $service): View
    {
        $service->expireStaleHolds();

        $enabled = Setting::isReservationEnabled() && Setting::isStoreOpen();
        $availableDurations = ReservationDepositRule::query()
            ->active()
            ->distinct()
            ->orderBy('duration_minutes')
            ->pluck('duration_minutes')
            ->values();
        if ($availableDurations->isEmpty()) {
            $availableDurations = collect([Setting::reservationDurationMinutes()]);
        }

        $defaultDuration = Setting::reservationDurationMinutes();
        $duration = (int) $request->query(
            'duration_minutes',
            $availableDurations->contains($defaultDuration) ? $defaultDuration : $availableDurations->first()
        );
        $buffer = Setting::reservationBufferMinutes();
        $holdExpiry = Setting::reservationHoldExpiryMinutes();
        $billPolicy = Setting::reservationDepositBillPolicy();
        $cancellationPolicy = Setting::reservationCancellationPolicy();
        $paymentQrUrl = Setting::paymentQrUrl();
        $contactPhone = Setting::contactPhone();
        $contactEmail = Setting::contactEmail();

        $partySize = max(1, min(50, (int) $request->query('party_size', 2)));
        $selectedDate = (string) $request->query('reservation_date', now()->toDateString());
        $slots = $service->timeSlotsForDate($selectedDate);
        $selectedSlot = (string) $request->query('time_slot', $slots[0]['value'] ?? '');

        $ruleMatch = ReservationDepositRule::matchSingleRule($partySize, $duration);
        $matchedRule = $ruleMatch['rule'];
        $depositError = $ruleMatch['error'];
        $depositAmount = $matchedRule ? (float) $matchedRule->deposit_amount : null;

        $availableTables = collect();
        if ($enabled && $matchedRule && $selectedSlot !== '') {
            try {
                $startTime = Carbon::parse("{$selectedDate} {$selectedSlot}");
                if ($startTime->isFuture()) {
                    $availableTables = $service->availableTables($partySize, $startTime, $duration, $buffer);
                }
            } catch (\Throwable) {
                $availableTables = collect();
            }
        }

        return view('reservations.create', compact(
            'enabled',
            'availableDurations',
            'duration',
            'buffer',
            'matchedRule',
            'depositError',
            'depositAmount',
            'holdExpiry',
            'billPolicy',
            'cancellationPolicy',
            'paymentQrUrl',
            'contactPhone',
            'contactEmail',
            'partySize',
            'selectedDate',
            'slots',
            'selectedSlot',
            'availableTables'
        ));
    }

    public function availability(Request $request, ReservationService $service): JsonResponse
    {
        if (! Setting::isReservationEnabled() || ! Setting::isStoreOpen()) {
            return response()->json([
                'enabled' => false,
                'slots' => [],
                'tables' => [],
            ]);
        }

        $data = $request->validate([
            'party_size' => ['required', 'integer', 'min:1', 'max:50'],
            'duration_minutes' => ['nullable', 'integer', 'min:30', 'max:360'],
            'date' => ['required', 'date'],
            'time_slot' => ['nullable', 'date_format:H:i'],
        ]);

        $slots = $service->timeSlotsForDate($data['date']);
        $selectedSlot = $data['time_slot'] ?? ($slots[0]['value'] ?? null);
        $tables = collect();

        $partySize = (int) $data['party_size'];
        $duration = (int) ($data['duration_minutes'] ?? Setting::reservationDurationMinutes());
        $ruleMatch = ReservationDepositRule::matchSingleRule($partySize, $duration);
        $matchedRule = $ruleMatch['rule'];

        if ($selectedSlot && $matchedRule) {
            try {
                $startTime = Carbon::parse("{$data['date']} {$selectedSlot}");
                if ($startTime->isFuture()) {
                    $tables = $service->availableTables(
                        $partySize,
                        $startTime,
                        $duration,
                        Setting::reservationBufferMinutes()
                    )->map(fn (Table $table) => [
                        'id' => $table->id,
                        'name' => $table->name,
                        'capacity' => $table->capacity,
                    ])->values();
                }
            } catch (\Throwable) {
                $tables = collect();
            }
        }

        return response()->json([
            'enabled' => true,
            'slots' => $slots,
            'selected_slot' => $selectedSlot,
            'duration_minutes' => $duration,
            'deposit_rule_matched' => $matchedRule !== null,
            'deposit_error' => $ruleMatch['error'],
            'deposit_amount' => $matchedRule ? (float) $matchedRule->deposit_amount : null,
            'deposit_rule_label' => $matchedRule?->displayLabel(),
            'tables' => $tables,
        ]);
    }

    public function store(Request $request, ReservationService $service): RedirectResponse
    {
        if (! Setting::isReservationEnabled() || ! Setting::isStoreOpen()) {
            throw ValidationException::withMessages([
                'reservation' => ['Table reservations are currently unavailable.'],
            ]);
        }

        $data = $request->validate([
            'party_size' => ['required', 'integer', 'min:1', 'max:50'],
            'duration_minutes' => ['nullable', 'integer', 'min:30', 'max:360'],
            'reservation_date' => ['required', 'date', 'after_or_equal:today'],
            'time_slot' => ['required', 'date_format:H:i'],
            'table_id' => ['required', 'integer', 'exists:tables,id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'payment_reference' => ['nullable', 'string', 'min:6', 'max:120', 'regex:/^[0-9]+$/'],
            'payment_proof' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'payment_reference.min' => 'Transaction ID must be at least 6 digits.',
            'payment_reference.regex' => 'Transaction ID must contain numbers only.',
        ]);

        $startTime = Carbon::parse("{$data['reservation_date']} {$data['time_slot']}");
        if ($startTime->isPast()) {
            throw ValidationException::withMessages([
                'time_slot' => ['Please select a future date and time slot.'],
            ]);
        }

        $duration = (int) ($data['duration_minutes'] ?? Setting::reservationDurationMinutes());
        $buffer = Setting::reservationBufferMinutes();
        $holdExpiryMinutes = Setting::reservationHoldExpiryMinutes();

        $ruleMatch = ReservationDepositRule::matchSingleRule((int) $data['party_size'], $duration);
        if (! $ruleMatch['rule']) {
            throw ValidationException::withMessages([
                'party_size' => [$ruleMatch['error']],
            ]);
        }
        $matchedRule = $ruleMatch['rule'];
        $depositAmount = (float) $matchedRule->deposit_amount;

        $proofPath = null;
        if ($request->hasFile('payment_proof')) {
            $proofPath = $request->file('payment_proof')->store('reservation-proofs', 'public');
            PublicStorageMirror::sync($proofPath);
        }

        $reservation = DB::transaction(function () use (
            $data,
            $startTime,
            $duration,
            $buffer,
            $matchedRule,
            $depositAmount,
            $holdExpiryMinutes,
            $proofPath,
            $service
        ) {
            $service->expireStaleHolds();

            $table = Table::query()->where('id', (int) $data['table_id'])->lockForUpdate()->firstOrFail();

            if ($table->capacity < (int) $data['party_size']) {
                throw ValidationException::withMessages([
                    'table_id' => ["Table {$table->name} only seats {$table->capacity} guests."],
                ]);
            }

            if (! $service->isTableAvailable($table, $startTime, $duration, $buffer)) {
                throw ValidationException::withMessages([
                    'table_id' => ["Table {$table->name} is no longer available for this time slot. Please choose another table or time."],
                ]);
            }

            return Reservation::create([
                'table_id' => $table->id,
                'deposit_rule_id' => $matchedRule->id,
                'deposit_rule_label' => $matchedRule->displayLabel(),
                'customer_name' => trim($data['customer_name']),
                'customer_phone' => trim($data['customer_phone']),
                'party_size' => (int) $data['party_size'],
                'reservation_date' => $startTime->toDateString(),
                'start_time' => $startTime,
                'end_time' => $startTime->copy()->addMinutes($duration),
                'duration_minutes' => $duration,
                'buffer_minutes' => $buffer,
                'status' => Reservation::STATUS_PENDING_REVIEW,
                'deposit_amount' => $depositAmount,
                'deposit_status' => $depositAmount > 0 ? Reservation::DEPOSIT_PENDING_REVIEW : Reservation::DEPOSIT_NOT_REQUIRED,
                'payment_method' => 'mmqr',
                'payment_reference' => filled($data['payment_reference'] ?? null) ? trim($data['payment_reference']) : null,
                'payment_proof_path' => $proofPath,
                'hold_expires_at' => now()->addMinutes($holdExpiryMinutes),
                'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            ]);
        });

        AdminNotification::create([
            'event_type' => 'reservation_pending',
            'event_key' => "reservation_pending_{$reservation->id}",
            'title' => "New Reservation {$reservation->booking_reference}",
            'body' => "{$reservation->customer_name} ({$reservation->party_size} guests) requested Table {$reservation->table->name} on {$reservation->start_time->format('M j, g:i A')}.",
            'url' => route('admin.reservations.show', $reservation),
            'order_id' => null,
            'play_sound' => true,
        ]);

        return redirect()
            ->route('reservations.show', $reservation->access_token)
            ->with('status', 'Reservation hold created. Submit your deposit details if not already attached so our staff can confirm your table.');
    }

    public function show(string $token, ReservationService $service): View
    {
        $service->expireStaleHolds();

        $reservation = Reservation::with(['table', 'session'])
            ->where('access_token', $token)
            ->firstOrFail();

        return view('reservations.show', [
            'reservation' => $reservation,
            'qrDataUri' => $service->generateConfirmationQrDataUri($reservation),
            'paymentQrUrl' => Setting::paymentQrUrl(),
            'billPolicy' => Setting::reservationDepositBillPolicy(),
            'cancellationPolicy' => Setting::reservationCancellationPolicy(),
        ]);
    }

    public function submitDeposit(Request $request, string $token, ReservationService $service): RedirectResponse
    {
        $service->expireStaleHolds();

        $reservation = Reservation::where('access_token', $token)->firstOrFail();

        if ($reservation->status !== Reservation::STATUS_PENDING_REVIEW) {
            return redirect()
                ->route('reservations.show', $token)
                ->withErrors(['deposit' => 'Deposit details can only be updated while the reservation is awaiting review.']);
        }

        $data = $request->validate([
            'payment_reference' => ['nullable', 'string', 'min:6', 'max:120', 'regex:/^[0-9]+$/'],
            'payment_proof' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ], [
            'payment_reference.min' => 'Transaction ID must be at least 6 digits.',
            'payment_reference.regex' => 'Transaction ID must contain numbers only.',
        ]);

        if (blank($data['payment_reference'] ?? null) && ! $request->hasFile('payment_proof')) {
            return back()->withErrors([
                'payment_reference' => 'Please enter a transaction ID or upload your payment screenshot.',
            ]);
        }

        $proofPath = $reservation->payment_proof_path;
        if ($request->hasFile('payment_proof')) {
            $proofPath = $request->file('payment_proof')->store('reservation-proofs', 'public');
            PublicStorageMirror::sync($proofPath);
        }

        $reservation->update([
            'payment_reference' => filled($data['payment_reference'] ?? null)
                ? trim($data['payment_reference'])
                : $reservation->payment_reference,
            'payment_proof_path' => $proofPath,
            'deposit_status' => Reservation::DEPOSIT_PENDING_REVIEW,
        ]);

        return redirect()
            ->route('reservations.show', $token)
            ->with('status', 'Deposit payment details submitted. Our staff will review and confirm your booking shortly.');
    }

    public function cancel(string $token): RedirectResponse
    {
        $reservation = Reservation::where('access_token', $token)->firstOrFail();

        if (! in_array($reservation->status, [Reservation::STATUS_PENDING_REVIEW, Reservation::STATUS_CONFIRMED], true)) {
            return redirect()
                ->route('reservations.show', $token)
                ->withErrors(['cancel' => 'This reservation can no longer be cancelled online.']);
        }

        $nextDepositStatus = $reservation->deposit_status === Reservation::DEPOSIT_PAID
            ? Reservation::DEPOSIT_REFUND_PENDING
            : $reservation->deposit_status;

        $reservation->update([
            'status' => Reservation::STATUS_CANCELLED,
            'qr_token' => null,
            'deposit_status' => $nextDepositStatus,
        ]);

        return redirect()
            ->route('reservations.show', $token)
            ->with('status', 'Your reservation has been cancelled and the table has been released.');
    }

    public function lookupForm(): View
    {
        return view('reservations.lookup');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'booking_reference' => ['required', 'string', 'max:24'],
            'customer_phone' => ['required', 'string', 'max:40'],
        ]);

        $ref = strtoupper(trim($data['booking_reference']));
        $phoneDigits = ReservationService::normalizePhone($data['customer_phone']);

        $reservation = Reservation::where('booking_reference', $ref)->first();
        if (! $reservation || ReservationService::normalizePhone($reservation->customer_phone) !== $phoneDigits) {
            return back()
                ->withInput()
                ->withErrors(['booking_reference' => 'No reservation matched that booking reference and phone number.']);
        }

        return redirect()->route('reservations.show', $reservation->access_token);
    }
}
