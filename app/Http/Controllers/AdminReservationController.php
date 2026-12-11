<?php

namespace App\Http\Controllers;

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
        $timeframe = (string) $request->query('timeframe', 'upcoming');

        $reservations = Reservation::with(['table', 'session', 'reviewer', 'checkedInBy', 'refundedBy'])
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
            ->orderBy('start_time')
            ->paginate(15)
            ->withQueryString();

        $pendingCount = Reservation::where('status', Reservation::STATUS_PENDING_REVIEW)->count();

        return view('admin.reservations.index', compact(
            'reservations',
            'search',
            'status',
            'depositStatus',
            'timeframe',
            'pendingCount'
        ));
    }

    public function show(Reservation $reservation, ReservationService $service): View
    {
        $service->expireStaleHolds();
        $reservation->refresh();
        $reservation->load(['table', 'session.orders', 'reviewer', 'checkedInBy', 'refundedBy']);

        return view('admin.reservations.show', compact('reservation'));
    }

    public function scanQr(string $qrToken, ReservationService $service): View
    {
        $service->expireStaleHolds();

        $reservation = Reservation::with(['table', 'session.orders', 'reviewer', 'checkedInBy', 'refundedBy'])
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

                $lockedTable = Table::where('id', $lockedReservation->table_id)->lockForUpdate()->firstOrFail();
                if (! $service->isTableAvailable(
                    $lockedTable,
                    $lockedReservation->start_time,
                    $lockedReservation->duration_minutes,
                    $lockedReservation->buffer_minutes,
                    $lockedReservation->id
                )) {
                    throw new \RuntimeException("Table {$lockedTable->name} is no longer available for this time slot.");
                }

                $depositRequired = (float) $lockedReservation->deposit_amount > 0;
                $hasPaymentEvidence = filled($lockedReservation->payment_reference) || filled($lockedReservation->payment_proof_path);
                if ($depositRequired && ! $hasPaymentEvidence) {
                    throw new \RuntimeException('Cannot confirm booking before the customer submits a deposit reference or payment slip.');
                }

                $lockedReservation->update([
                    'status' => Reservation::STATUS_CONFIRMED,
                    'deposit_status' => $depositRequired ? Reservation::DEPOSIT_PAID : Reservation::DEPOSIT_NOT_REQUIRED,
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

    public function markRefunded(Reservation $reservation): RedirectResponse
    {
        if ($reservation->deposit_status !== Reservation::DEPOSIT_REFUND_PENDING) {
            return back()->withErrors(['refund' => 'Only deposits marked Refund Pending can be completed as Refunded.']);
        }

        $reservation->update([
            'deposit_status' => Reservation::DEPOSIT_REFUNDED,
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

                $lockedTable = Table::where('id', $lockedReservation->table_id)->lockForUpdate()->firstOrFail();
                $existingActive = TableSession::where('table_id', $lockedTable->id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if ($existingActive) {
                    throw new \RuntimeException("Table {$lockedTable->name} still has an active dining session (#{$existingActive->id}). Close it before seating this reservation.");
                }

                $session = TableSession::create([
                    'table_id' => $lockedTable->id,
                    'join_code' => TableSession::generateJoinCode(),
                    'status' => 'active',
                    'opened_at' => now(),
                ]);

                $lockedTable->update(['status' => 'occupied']);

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

        return redirect()
            ->route('admin.reservations.show', $reservation)
            ->with('success', "Guest checked in! Table {$reservation->table->name} is now occupied with an active dining session.");
    }

    public function complete(Reservation $reservation): RedirectResponse
    {
        if (! in_array($reservation->status, [Reservation::STATUS_CONFIRMED, Reservation::STATUS_SEATED], true)) {
            return back()->withErrors(['complete' => 'Only confirmed or seated reservations can be completed.']);
        }

        $reservation->update([
            'status' => Reservation::STATUS_COMPLETED,
            'qr_token' => null,
        ]);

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
}
