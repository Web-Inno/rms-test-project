<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerCoupon;
use App\Models\Reservation;
use App\Models\Table;
use App\Models\TableSession;
use App\Services\ReservationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminReservationController extends Controller
{
    public function index(Request $request, ReservationService $service): View
    {
        $service->expireStaleHolds();

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $depositStatus = (string) $request->query('deposit_status', '');
        $timeframe = (string) $request->query('timeframe', 'all');
        $sort = (string) $request->query('sort', 'latest');
        if (! in_array($sort, ['latest', 'oldest', 'soonest', 'latest_slot'], true)) {
            $sort = 'latest';
        }

        $reservations = Reservation::with(['table', 'tables', 'session', 'reviewer', 'checkedInBy', 'refundedBy'])
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $q) use ($search) {
                $q->where('booking_reference', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhereHas('table', fn (Builder $t) => $t->where('name', 'like', "%{$search}%"));
            }))
            ->when($status !== '', fn (Builder $q) => $q->where('status', $status))
            ->when($depositStatus !== '', fn (Builder $q) => $q->where('deposit_status', $depositStatus))
            ->when($timeframe === 'upcoming', fn (Builder $q) => $q->where('end_time', '>=', now()))
            ->when($timeframe === 'today', fn (Builder $q) => $q->whereDate('reservation_date', now()->toDateString()))
            ->when($timeframe === 'past', fn (Builder $q) => $q->where('end_time', '<', now()))
            ->when($sort === 'latest', fn (Builder $q) => $q->orderByDesc('created_at')->orderByDesc('id'))
            ->when($sort === 'oldest', fn (Builder $q) => $q->orderBy('created_at')->orderBy('id'))
            ->when($sort === 'soonest', fn (Builder $q) => $q->orderBy('start_time')->orderByDesc('id'))
            ->when($sort === 'latest_slot', fn (Builder $q) => $q->orderByDesc('start_time')->orderByDesc('id'))
            ->paginate(15)
            ->withQueryString();

        $pendingCount = Reservation::where('status', Reservation::STATUS_PENDING_REVIEW)->count();

        return view('admin.reservations.index', compact(
            'reservations',
            'search',
            'status',
            'depositStatus',
            'timeframe',
            'sort',
            'pendingCount'
        ));
    }

    public function show(Reservation $reservation, ReservationService $service): View
    {
        $service->expireStaleHolds();
        $reservation->refresh();
        $reservation->load(['table', 'tables', 'session.orders', 'reviewer', 'depositPaymentVerifier', 'checkedInBy', 'refundedBy', 'mealVouchers.customer']);

        return view('admin.reservations.show', compact('reservation'));
    }

    public function scanQr(string $qrToken, ReservationService $service): View
    {
        $service->expireStaleHolds();

        $reservation = Reservation::with(['table', 'tables', 'session.orders', 'reviewer', 'checkedInBy', 'refundedBy'])
            ->where('qr_token', $qrToken)
            ->firstOrFail();

        abort_unless($reservation->hasValidQrToken(), 410, 'This reservation QR code is no longer valid.');

        return view('admin.reservations.show', compact('reservation'));
    }

    public function accept(Reservation $reservation, ReservationService $service): RedirectResponse
    {
        try {
            DB::transaction(function () use ($reservation, $service) {
                $service->expireStaleHolds();

                $lockedReservation = Reservation::where('id', $reservation->id)->lockForUpdate()->firstOrFail();
                if ($lockedReservation->status !== Reservation::STATUS_PENDING_REVIEW) {
                    throw new \RuntimeException('Only pending reservations can be accepted.');
                }

                $assignedIds = $lockedReservation->tables()->pluck('tables.id')->all();
                if (empty($assignedIds) && $lockedReservation->table_id) {
                    $assignedIds = [$lockedReservation->table_id];
                }

                $lockedTables = Table::whereIn('id', $assignedIds)->orderBy('id')->lockForUpdate()->get();
                foreach ($lockedTables as $lockedTable) {
                    if (! $service->isTableAvailable(
                        $lockedTable,
                        $lockedReservation->start_time,
                        $lockedReservation->duration_minutes,
                        $lockedReservation->buffer_minutes,
                        $lockedReservation->id
                    )) {
                        throw new \RuntimeException("Table {$lockedTable->name} is no longer available for this time slot.");
                    }
                }

                $depositRequired = (float) $lockedReservation->deposit_amount > 0;
                $hasPaymentEvidence = filled($lockedReservation->payment_reference) || filled($lockedReservation->payment_proof_path);
                if ($depositRequired && ! $hasPaymentEvidence) {
                    throw new \RuntimeException('Cannot confirm booking before the customer submits a deposit reference or payment slip.');
                }

                $lockedReservation->update([
                    'status' => Reservation::STATUS_CONFIRMED,
                    'deposit_status' => $depositRequired ? Reservation::DEPOSIT_PAID : Reservation::DEPOSIT_NOT_REQUIRED,
                    'deposit_paid_amount' => $depositRequired ? $lockedReservation->deposit_amount : 0,
                    'deposit_payment_verified_at' => $depositRequired ? now() : null,
                    'deposit_payment_verified_by' => $depositRequired ? Auth::id() : null,
                    'qr_token' => Str::random(40),
                    'hold_expires_at' => null,
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['accept' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.reservations.show', $reservation)
            ->with('success', "Reservation {$reservation->booking_reference} confirmed and QR check-in token generated.");
    }

    public function reject(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        if (! in_array($reservation->status, [Reservation::STATUS_PENDING_REVIEW, Reservation::STATUS_CONFIRMED], true)) {
            return back()->withErrors(['reject' => 'This reservation cannot be rejected in its current state.']);
        }

        $hadPayment = $reservation->deposit_status === Reservation::DEPOSIT_PAID
            || (float) $reservation->deposit_paid_amount > 0
            || filled($reservation->payment_reference)
            || filled($reservation->payment_proof_path);

        $reservation->update([
            'status' => Reservation::STATUS_REJECTED,
            'qr_token' => null,
            'hold_expires_at' => null,
            'rejection_reason' => trim($data['rejection_reason']),
            'deposit_status' => $hadPayment && (float) $reservation->deposit_amount > 0
                ? Reservation::DEPOSIT_REFUND_PENDING
                : Reservation::DEPOSIT_REJECTED,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return redirect()
            ->route('admin.reservations.show', $reservation)
            ->with('success', "Reservation {$reservation->booking_reference} rejected and table slot released.");
    }

    public function markRefunded(Request $request, Reservation $reservation): RedirectResponse
    {
        if ($reservation->deposit_status !== Reservation::DEPOSIT_REFUND_PENDING) {
            return back()->withErrors(['refund' => 'Only deposits marked Refund Pending can be completed as Refunded.']);
        }

        $maxRefundable = max(0.0, (float) $reservation->deposit_amount);
        $data = $request->validate([
            'deposit_refunded_amount' => ['nullable', 'numeric', 'min:0', "max:{$maxRefundable}"],
            'refund_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $refundedAmount = isset($data['deposit_refunded_amount'])
            ? (float) $data['deposit_refunded_amount']
            : $maxRefundable;

        $nextStatus = ($maxRefundable > 0 && $refundedAmount > 0 && $refundedAmount < $maxRefundable)
            ? Reservation::DEPOSIT_PARTIALLY_REFUNDED
            : Reservation::DEPOSIT_REFUNDED;

        $reservation->update([
            'deposit_status' => $nextStatus,
            'deposit_refunded_amount' => number_format($refundedAmount, 2, '.', ''),
            'refund_notes' => filled($data['refund_notes'] ?? null) ? trim($data['refund_notes']) : null,
            'refunded_by' => Auth::id(),
            'refunded_at' => now(),
        ]);

        return redirect()
            ->route('admin.reservations.show', $reservation)
            ->with('success', "Deposit refund recorded for {$reservation->booking_reference}.");
    }

    public function checkIn(Reservation $reservation): RedirectResponse
    {
        try {
            DB::transaction(function () use ($reservation) {
                $lockedReservation = Reservation::where('id', $reservation->id)->lockForUpdate()->firstOrFail();
                if ($lockedReservation->status !== Reservation::STATUS_CONFIRMED) {
                    throw new \RuntimeException('Only confirmed reservations can be checked in.');
                }

                $assignedIds = $lockedReservation->tables()->pluck('tables.id')->all();
                if (empty($assignedIds) && $lockedReservation->table_id) {
                    $assignedIds = [$lockedReservation->table_id];
                }

                $lockedTables = Table::whereIn('id', $assignedIds)->orderBy('id')->lockForUpdate()->get();
                foreach ($lockedTables as $lockedTable) {
                    $existingActive = TableSession::activeForTable($lockedTable->id, true);

                    if ($existingActive) {
                        throw new \RuntimeException("Table {$lockedTable->name} still has an active dining session (#{$existingActive->id}). Close it before seating this reservation.");
                    }
                }

                $session = TableSession::create([
                    'table_id' => $lockedTables->first()->id,
                    'reservation_id' => $lockedReservation->id,
                    'join_code' => TableSession::generateJoinCode(),
                    'status' => 'active',
                    'opened_at' => now(),
                ]);
                $session->tables()->sync($lockedTables->pluck('id')->all());

                foreach ($lockedTables as $lockedTable) {
                    $lockedTable->update(['status' => 'occupied']);
                }

                $lockedReservation->update([
                    'status' => Reservation::STATUS_SEATED,
                    'table_session_id' => $session->id,
                    'checked_in_by' => Auth::id(),
                    'checked_in_at' => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['check_in' => $e->getMessage()]);
        }

        $reservation->load('tables');

        return redirect()
            ->route('admin.reservations.show', $reservation)
            ->with('success', "Guest checked in! {$reservation->tablesLabel()} now occupied with an active dining session.");
    }

    public function complete(Reservation $reservation): RedirectResponse
    {
        if (! in_array($reservation->status, [Reservation::STATUS_CONFIRMED, Reservation::STATUS_SEATED], true)) {
            return back()->withErrors(['complete' => 'Only confirmed or seated reservations can be completed.']);
        }

        DB::transaction(function () use ($reservation) {
            $locked = Reservation::where('id', $reservation->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'status' => Reservation::STATUS_COMPLETED,
                'qr_token' => null,
            ]);

            $activeSessions = TableSession::query()
                ->where('status', 'active')
                ->where(function ($q) use ($locked) {
                    $q->where('reservation_id', $locked->id);
                    if ($locked->table_session_id) {
                        $q->orWhere('id', $locked->table_session_id);
                    }
                })
                ->lockForUpdate()
                ->get();

            $tableIdsToReset = $locked->tables()->pluck('tables.id')->all();
            if ($locked->table_id) {
                $tableIdsToReset[] = $locked->table_id;
            }

            foreach ($activeSessions as $session) {
                $tableIdsToReset = array_merge(
                    $tableIdsToReset,
                    $session->tables()->pluck('tables.id')->all(),
                    $session->table_id ? [$session->table_id] : []
                );
                $session->update([
                    'status' => 'closed',
                    'closed_at' => now(),
                    'closed_by' => Auth::id(),
                ]);
            }

            $uniqueTableIds = array_values(array_unique(array_filter($tableIdsToReset)));
            if (! empty($uniqueTableIds)) {
                Table::whereIn('id', $uniqueTableIds)
                    ->where('status', 'occupied')
                    ->update(['status' => 'cleaning']);
            }
        });

        return redirect()
            ->route('admin.reservations.show', $reservation)
            ->with('success', "Reservation {$reservation->booking_reference} marked completed.");
    }

    public function noShow(Reservation $reservation): RedirectResponse
    {
        if ($reservation->status !== Reservation::STATUS_CONFIRMED) {
            return back()->withErrors(['no_show' => 'Only confirmed reservations can be marked as no-show.']);
        }

        $reservation->update([
            'status' => Reservation::STATUS_NO_SHOW,
            'qr_token' => null,
        ]);

        return redirect()
            ->route('admin.reservations.show', $reservation)
            ->with('success', "Reservation {$reservation->booking_reference} marked as no-show.");
    }

    public function cancel(Reservation $reservation): RedirectResponse
    {
        if (! in_array($reservation->status, [Reservation::STATUS_PENDING_REVIEW, Reservation::STATUS_CONFIRMED], true)) {
            return back()->withErrors(['cancel' => 'This reservation cannot be cancelled in its current state.']);
        }

        $reservation->update([
            'status' => Reservation::STATUS_CANCELLED,
            'qr_token' => null,
            'hold_expires_at' => null,
            'deposit_status' => $reservation->deposit_status === Reservation::DEPOSIT_PAID
                ? Reservation::DEPOSIT_REFUND_PENDING
                : $reservation->deposit_status,
        ]);

        return redirect()
            ->route('admin.reservations.show', $reservation)
            ->with('success', "Reservation {$reservation->booking_reference} cancelled.");
    }

    public function issueMealVoucher(Request $request, Reservation $reservation): RedirectResponse
    {
        abort_unless(
            in_array($reservation->status, [Reservation::STATUS_CONFIRMED, Reservation::STATUS_SEATED], true),
            422,
            'Meal vouchers can only be issued for confirmed or seated reservations.'
        );

        $data = $request->validate([
            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'minimum_order_amount' => ['nullable', 'numeric', 'min:0'],
            'maximum_discount' => ['nullable', 'numeric', 'min:0.01'],
            'validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'restrict_to_reservation' => ['nullable', 'boolean'],
        ]);

        if ($data['discount_type'] === 'percentage' && (float) $data['discount_value'] > 100) {
            return back()->withErrors(['discount_value' => 'Percentage discount cannot exceed 100%.'])->withInput();
        }

        $phone = trim((string) $reservation->customer_phone);
        if ($phone === '') {
            return back()->withErrors(['meal_voucher' => 'Reservation has no customer phone number.']);
        }

        $restrict = $request->boolean('restrict_to_reservation', true);

        $coupon = DB::transaction(function () use ($reservation, $data, $phone, $restrict) {
            $customer = Customer::where('phone', $phone)->first();
            if (! $customer) {
                $customer = Customer::create([
                    'name' => $reservation->customer_name ?: 'Reservation Guest',
                    'phone' => $phone,
                ]);
            }

            do {
                $code = 'RESV-' . Str::upper(Str::random(8));
            } while (CustomerCoupon::where('coupon_code', $code)->exists());

            return CustomerCoupon::create([
                'customer_id' => $customer->id,
                'promotion_id' => null,
                'reservation_id' => $restrict ? $reservation->id : null,
                'table_session_id' => $restrict ? $reservation->table_session_id : null,
                'coupon_code' => $code,
                'discount_type' => $data['discount_type'],
                'discount_value' => $data['discount_value'],
                'minimum_order_amount' => $data['minimum_order_amount'] ?? 0,
                'maximum_discount' => $data['maximum_discount'] ?? null,
                'expires_at' => now()->addDays((int) $data['validity_days']),
            ]);
        });

        return back()->with('success', "Meal voucher {$coupon->coupon_code} issued for {$reservation->customer_name} (applies to meal order, not deposit).");
    }

    public function destroy(Reservation $reservation): RedirectResponse
    {
        if (in_array($reservation->status, [Reservation::STATUS_CONFIRMED, Reservation::STATUS_SEATED], true)) {
            return back()->withErrors([
                'delete' => 'Active confirmed or seated reservations cannot be deleted directly. Cancel or complete the booking first.',
            ]);
        }

        if ($reservation->payment_proof_path) {
            Storage::disk('public')->delete($reservation->payment_proof_path);
            \App\Support\PublicStorageMirror::delete($reservation->payment_proof_path);
        }

        $ref = $reservation->booking_reference;
        $reservation->delete();

        return redirect()
            ->route('admin.reservations.index')
            ->with('success', "Reservation {$ref} deleted.");
    }

    public function batchDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $reservations = Reservation::whereIn('id', $data['ids'])->get();
        $deleted = 0;
        $skippedActive = 0;

        foreach ($reservations as $reservation) {
            if (in_array($reservation->status, [Reservation::STATUS_CONFIRMED, Reservation::STATUS_SEATED], true)) {
                $skippedActive++;
                continue;
            }

            if ($reservation->payment_proof_path) {
                Storage::disk('public')->delete($reservation->payment_proof_path);
                \App\Support\PublicStorageMirror::delete($reservation->payment_proof_path);
            }

            $reservation->delete();
            $deleted++;
        }

        if ($deleted === 0 && $skippedActive > 0) {
            return back()->withErrors([
                'delete' => 'Active confirmed or seated reservations cannot be deleted directly. Cancel or complete them first.',
            ]);
        }

        $msg = $skippedActive > 0
            ? "{$deleted} reservation(s) deleted. {$skippedActive} confirmed/seated reservation(s) skipped."
            : "{$deleted} reservation(s) deleted.";

        return redirect()
            ->route('admin.reservations.index')
            ->with('success', $msg);
    }
}
