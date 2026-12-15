<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\Reservation;
use App\Models\ReservationDepositRule;
use App\Models\Setting;
use App\Models\Table;
use App\Services\ReservationDepositService;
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
    public function create(Request $request, ReservationService $service, ReservationDepositService $depositService): View
    {
        $service->expireStaleHolds();

        $enabled = Setting::isReservationEnabled() && Setting::isStoreOpen();
        $hasReservableTables = Table::query()->where('is_active', true)->where('is_reservable', true)->exists();
        $activeRules = ReservationDepositRule::query()->active()->get();
        $hasActiveDepositRules = $activeRules->isNotEmpty() || Setting::isReservationFallbackDepositEnabled();

        $candidateDurations = [30, 60, 90, 120, 150, 180, 240, 300, 360];
        $availableDurations = $activeRules->flatMap(function (ReservationDepositRule $rule) use ($candidateDurations) {
            $min = (int) ($rule->min_duration_minutes ?: $rule->duration_minutes);
            $max = (int) ($rule->max_duration_minutes ?: $rule->duration_minutes);
            $points = array_filter($candidateDurations, fn (int $d) => $d >= $min && $d <= $max);
            $points[] = $min;
            $points[] = $max;
            return $points;
        })->unique()->sort()->values();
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

        $partySize = max(1, min(200, (int) $request->query('party_size', 2)));
        $selectedDate = (string) $request->query('reservation_date', now()->toDateString());
        $slots = $service->timeSlotsForDate($selectedDate);
        $validSlotValues = collect($slots)->pluck('value');
        $selectedSlot = (string) $request->query('time_slot', $slots[0]['value'] ?? '');
        if ($selectedSlot !== '' && ! $validSlotValues->contains($selectedSlot)) {
            $selectedSlot = $slots[0]['value'] ?? '';
        }

        $depositResult = $depositService->calculateDeposit($partySize, $duration);
        $matchedRule = $depositResult['rule'];
        $depositMatched = $depositResult['matched'];
        $depositRuleLabel = $depositResult['rule_label'];
        $depositError = $depositResult['error'];
        $depositAmount = $depositResult['deposit_amount'];

        $availableTables = collect();
        if ($enabled && $depositMatched && $selectedSlot !== '' && $validSlotValues->contains($selectedSlot)) {
            try {
                $startTime = Carbon::parse("{$selectedDate} {$selectedSlot}");
                if ($startTime->isFuture()) {
                    $availableTables = $service->availableTables($partySize, $startTime, $duration, $buffer);
                }
            } catch (\Throwable) {
                $availableTables = collect();
            }
        }

        $multiTableRequired = $availableTables->isNotEmpty()
            && $availableTables->contains(fn (Table $t) => $t->capacity < $partySize);

        return view('reservations.create', compact(
            'enabled',
            'hasReservableTables',
            'hasActiveDepositRules',
            'availableDurations',
            'duration',
            'buffer',
            'matchedRule',
            'depositMatched',
            'depositRuleLabel',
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
            'availableTables',
            'multiTableRequired'
        ));
    }

    public function availability(Request $request, ReservationService $service, ReservationDepositService $depositService): JsonResponse
    {
        if (! Setting::isReservationEnabled() || ! Setting::isStoreOpen()) {
            return response()->json([
                'enabled' => false,
                'slots' => [],
                'tables' => [],
            ]);
        }

        $data = $request->validate([
            'party_size' => ['required', 'integer', 'min:1', 'max:200'],
            'duration_minutes' => ['nullable', 'integer', 'min:30', 'max:360'],
            'date' => ['required', 'date'],
            'time_slot' => ['nullable', 'date_format:H:i'],
        ]);

        $slots = $service->timeSlotsForDate($data['date']);
        $validSlotValues = collect($slots)->pluck('value');
        $selectedSlot = $data['time_slot'] ?? ($slots[0]['value'] ?? null);
        $tables = collect();

        $partySize = (int) $data['party_size'];
        $duration = (int) ($data['duration_minutes'] ?? Setting::reservationDurationMinutes());
        $depositResult = $depositService->calculateDeposit($partySize, $duration);

        if ($selectedSlot && $validSlotValues->contains($selectedSlot) && $depositResult['matched']) {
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

        $multiTableRequired = $tables->isNotEmpty()
            && $tables->contains(fn ($t) => (int) $t['capacity'] < $partySize);

        return response()->json([
            'enabled' => true,
            'slots' => $slots,
            'selected_slot' => $selectedSlot,
            'duration_minutes' => $duration,
            'deposit_rule_matched' => $depositResult['matched'],
            'deposit_error' => $depositResult['error'],
            'deposit_amount' => $depositResult['deposit_amount'],
            'deposit_rule_label' => $depositResult['rule_label'],
            'multi_table_required' => $multiTableRequired,
            'tables' => $tables,
        ]);
    }

    public function store(Request $request, ReservationService $service, ReservationDepositService $depositService): RedirectResponse
    {
        if (! Setting::isReservationEnabled() || ! Setting::isStoreOpen()) {
            throw ValidationException::withMessages([
                'reservation' => ['Table reservations are currently unavailable.'],
            ]);
        }

        $data = $request->validate([
            'party_size' => ['required', 'integer', 'min:1', 'max:200'],
            'duration_minutes' => ['nullable', 'integer', 'min:30', 'max:360'],
            'reservation_date' => ['required', 'date', 'after_or_equal:today'],
            'time_slot' => ['required', 'date_format:H:i'],
            'table_id' => ['required_without:table_ids', 'nullable', 'integer', 'exists:tables,id'],
            'table_ids' => ['required_without:table_id', 'nullable', 'array', 'min:1'],
            'table_ids.*' => ['integer', 'distinct', 'exists:tables,id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'payment_reference' => ['nullable', 'string', 'digits:6'],
            'payment_proof' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'payment_reference.digits' => 'Transaction ID must be the last 6 digits (numbers only).',
        ]);

        $startTime = Carbon::parse("{$data['reservation_date']} {$data['time_slot']}");
        if ($startTime->isPast()) {
            throw ValidationException::withMessages([
                'time_slot' => ['Please select a future date and time slot.'],
            ]);
        }

        $validSlots = collect($service->timeSlotsForDate($data['reservation_date']))->pluck('value');
        if (! $validSlots->contains($data['time_slot'])) {
            throw ValidationException::withMessages([
                'time_slot' => ['Please select a valid reservation time slot.'],
            ]);
        }

        $duration = (int) ($data['duration_minutes'] ?? Setting::reservationDurationMinutes());
        $buffer = Setting::reservationBufferMinutes();
        $holdExpiryMinutes = Setting::reservationHoldExpiryMinutes();

        $depositResult = $depositService->calculateDeposit((int) $data['party_size'], $duration);
        if (! $depositResult['matched']) {
            throw ValidationException::withMessages([
                'party_size' => [$depositResult['error']],
            ]);
        }
        $matchedRule = $depositResult['rule'];
        $matchedRuleLabel = $depositResult['rule_label'];
        $depositAmount = (float) $depositResult['deposit_amount'];

        $proofPath = null;
        if ($request->hasFile('payment_proof')) {
            $proofPath = $request->file('payment_proof')->store('reservation-proofs', 'public');
            PublicStorageMirror::sync($proofPath);
        }

        $requestedTableIds = collect($data['table_ids'] ?? [$data['table_id']])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $reservation = DB::transaction(function () use (
            $data,
            $requestedTableIds,
            $startTime,
            $duration,
            $buffer,
            $matchedRule,
            $matchedRuleLabel,
            $depositAmount,
            $holdExpiryMinutes,
            $proofPath,
            $service
        ) {
            $service->expireStaleHolds();

            $tables = Table::query()
                ->whereIn('id', $requestedTableIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $partySize = (int) $data['party_size'];
            $combinedCapacity = (int) $tables->sum('capacity');

            if ($combinedCapacity < $partySize) {
                $errKey = isset($data['table_ids']) ? 'table_ids' : 'table_id';
                $msg = $tables->count() === 1
                    ? "Table {$tables->first()->name} only seats {$tables->first()->capacity} guests."
                    : "Selected tables only seat {$combinedCapacity} guests, but your party size is {$partySize}.";
                throw ValidationException::withMessages([$errKey => [$msg]]);
            }

            if ($tables->count() > 1) {
                $smallestCap = (int) $tables->min('capacity');
                if (($combinedCapacity - $smallestCap) >= $partySize) {
                    throw ValidationException::withMessages([
                        'table_ids' => ["You already have enough seats for {$partySize} guests without adding extra tables."],
                    ]);
                }
            }

            foreach ($tables as $table) {
                if (! $service->isTableAvailable($table, $startTime, $duration, $buffer)) {
                    $errKey = isset($data['table_ids']) ? 'table_ids' : 'table_id';
                    throw ValidationException::withMessages([
                        $errKey => ["Table {$table->name} is no longer available for this time slot. Please choose another table or time."],
                    ]);
                }
            }

            $hasEvidence = filled($data['payment_reference'] ?? null) || filled($proofPath);
            $initialDepositStatus = $depositAmount <= 0
                ? Reservation::DEPOSIT_NOT_REQUIRED
                : ($hasEvidence ? Reservation::DEPOSIT_PENDING_REVIEW : Reservation::DEPOSIT_UNPAID);

            $reservation = Reservation::create([
                'table_id' => $tables->first()->id,
                'deposit_rule_id' => $matchedRule?->id,
                'deposit_rule_label' => $matchedRuleLabel,
                'customer_name' => trim($data['customer_name']),
                'customer_phone' => trim($data['customer_phone']),
                'party_size' => $partySize,
                'reservation_date' => $startTime->toDateString(),
                'start_time' => $startTime,
                'end_time' => $startTime->copy()->addMinutes($duration),
                'duration_minutes' => $duration,
                'buffer_minutes' => $buffer,
                'status' => Reservation::STATUS_PENDING_REVIEW,
                'deposit_amount' => $depositAmount,
                'deposit_paid_amount' => 0,
                'deposit_status' => $initialDepositStatus,
                'payment_method' => 'mmqr',
                'payment_reference' => filled($data['payment_reference'] ?? null) ? trim($data['payment_reference']) : null,
                'payment_proof_path' => $proofPath,
                'hold_expires_at' => now()->addMinutes($holdExpiryMinutes),
                'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            ]);

            $reservation->tables()->sync($tables->pluck('id')->all());

            return $reservation->load('tables');
        });

        \App\Services\StaffNotificationService::notifyReservationPending($reservation);

        return redirect()
            ->route('reservations.show', $reservation->access_token)
            ->with('status', 'Reservation hold created. Submit your deposit details if not already attached so our staff can confirm your table.');
    }

    public function show(string $token, ReservationService $service): View
    {
        $service->expireStaleHolds();

        $reservation = Reservation::with(['table', 'tables', 'session'])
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

        $proofRule = $reservation->payment_proof_path ? 'nullable' : 'required';

        $data = $request->validate([
            'payment_reference' => ['required', 'string', 'digits:6'],
            'payment_proof' => [$proofRule, 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ], [
            'payment_reference.required' => 'Please enter the last 6 digits of your transaction ID.',
            'payment_reference.digits' => 'Transaction ID must be the last 6 digits (numbers only).',
            'payment_proof.required' => 'Please upload your payment screenshot.',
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
