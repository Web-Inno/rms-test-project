@extends('admin.layouts.app')

@section('title', "Reservation {$reservation->booking_reference} | Admin Panel")
@section('page-title', "Reservation {$reservation->booking_reference}")
@section('page-subtitle', 'Verify deposit, confirm booking, and check in guests on arrival')

@section('content')
    <div class="mx-auto max-w-4xl space-y-5">
        <div class="flex items-center justify-between">
            <a href="{{ route('admin.reservations.index') }}" class="admin-btn-neutral px-3 py-1.5 text-xs">
                &larr; Back to Reservations
            </a>
            <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-bold text-orange-800 dark:bg-orange-500/20 dark:text-orange-300">
                {{ $reservation->statusLabel() }}
            </span>
        </div>

        @if (session('success'))
            <p role="status" class="rounded-xl border border-green-200/80 bg-green-50/80 p-3 text-sm text-green-800 dark:border-green-900/50 dark:bg-green-950/50 dark:text-green-300">
                {{ session('success') }}
            </p>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200/80 bg-red-50/80 p-4 text-sm text-red-800 dark:border-red-900/50 dark:bg-red-950/50 dark:text-red-300">
                {{ $errors->first() }}
            </div>
        @endif

        <section class="admin-glass-card p-6 space-y-4">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Booking &amp; Deposit Details</h2>

            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">Guest</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ $reservation->customer_name }} ({{ $reservation->customer_phone }})</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">Table &amp; Party Size</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ $reservation->tablesLabel() }} · {{ $reservation->party_size }} guests</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">Time Slot</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900 dark:text-white">
                        {{ $reservation->start_time->format('M j, Y · g:i A') }} – {{ $reservation->end_time->format('g:i A') }}
                        ({{ $reservation->duration_minutes }}m + {{ $reservation->buffer_minutes }}m buffer)
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">Deposit Status</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900 dark:text-white">
                        {{ number_format((float) $reservation->deposit_amount, 0) }} MMK · {{ $reservation->depositStatusLabel() }}
                    </dd>
                    @if ($reservation->deposit_rule_label)
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Rule: {{ $reservation->deposit_rule_label }}</p>
                    @endif
                    @if ($reservation->deposit_payment_verified_at)
                        <p class="mt-0.5 text-xs text-emerald-600 dark:text-emerald-400">
                            Verified {{ number_format((float) $reservation->deposit_paid_amount, 0) }} MMK by {{ $reservation->depositPaymentVerifier?->name ?? 'Staff' }} · {{ $reservation->deposit_payment_verified_at->format('M j, g:i A') }}
                        </p>
                    @endif
                    @if ($reservation->refunded_at)
                        <p class="mt-0.5 text-xs text-sky-600 dark:text-sky-400">
                            Refunded {{ number_format((float) ($reservation->deposit_refunded_amount ?? $reservation->deposit_amount), 0) }} MMK · {{ $reservation->refunded_at->format('M j, g:i A') }}
                            @if ($reservation->refund_notes)
                                ({{ $reservation->refund_notes }})
                            @endif
                        </p>
                    @endif
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">Payment Reference</dt>
                    <dd class="mt-0.5 text-slate-800 dark:text-slate-200">{{ $reservation->payment_reference ?: '—' }}</dd>
                </div>
                @if ($reservation->hold_expires_at)
                    <div>
                        <dt class="text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">Hold Expires At</dt>
                        <dd class="mt-0.5 text-slate-800 dark:text-slate-200">{{ $reservation->hold_expires_at->format('M j, Y · g:i A') }}</dd>
                    </div>
                @endif
            </dl>

            @if ($reservation->payment_proof_path)
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">Deposit Screenshot</p>
                    <a href="{{ asset('storage/' . ltrim($reservation->payment_proof_path, '/')) }}" target="_blank" rel="noopener">
                        <img src="{{ asset('storage/' . ltrim($reservation->payment_proof_path, '/')) }}" alt="Deposit Proof" class="max-h-64 rounded-xl border border-stone-200 object-contain dark:border-stone-700">
                    </a>
                </div>
            @endif

            @if ($reservation->session)
                <div class="rounded-xl border border-orange-200 bg-orange-50/70 p-4 text-sm dark:border-orange-500/30 dark:bg-orange-500/10">
                    <p class="font-bold text-orange-900 dark:text-orange-200">
                        Active Table Session #{{ $reservation->session->id }} · Join Code: <span class="font-mono">{{ $reservation->session->join_code }}</span>
                    </p>
                    @if ($reservation->table)
                        <p class="mt-1 text-xs text-stone-700 dark:text-stone-300">
                            Guest Menu Link: <a href="{{ $reservation->table->menu_url }}" target="_blank" class="underline">{{ $reservation->table->menu_url }}</a>
                        </p>
                    @endif
                </div>
            @endif

            @if ($reservation->rejection_reason)
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
                    <span class="font-bold">Rejection Reason:</span> {{ $reservation->rejection_reason }}
                </div>
            @endif
        </section>

        {{-- Actions --}}
        <section class="admin-glass-card p-6 space-y-4">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Actions</h2>

            <div class="flex flex-wrap gap-3">
                @if ($reservation->status === \App\Models\Reservation::STATUS_PENDING_REVIEW)
                    <form method="POST" action="{{ route('admin.reservations.accept', $reservation) }}">
                        @csrf
                        <button type="submit" class="admin-btn-primary px-4 py-2 text-sm">
                            Verify Deposit &amp; Confirm
                        </button>
                    </form>
                @endif

                @if ($reservation->status === \App\Models\Reservation::STATUS_CONFIRMED)
                    <form method="POST" action="{{ route('admin.reservations.checkin', $reservation) }}">
                        @csrf
                        <button type="submit" class="admin-btn-primary px-4 py-2 text-sm">
                            Check In &amp; Open Table Session
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.reservations.no-show', $reservation) }}">
                        @csrf
                        <button type="submit" class="admin-btn-neutral px-4 py-2 text-sm">
                            Mark No-Show
                        </button>
                    </form>
                @endif

                @if (in_array($reservation->status, [\App\Models\Reservation::STATUS_CONFIRMED, \App\Models\Reservation::STATUS_SEATED], true))
                    <form method="POST" action="{{ route('admin.reservations.complete', $reservation) }}">
                        @csrf
                        <button type="submit" class="admin-btn-info px-4 py-2 text-sm">
                            Mark Completed
                        </button>
                    </form>
                @endif

                @if ($reservation->deposit_status === \App\Models\Reservation::DEPOSIT_REFUND_PENDING)
                    <form method="POST" action="{{ route('admin.reservations.refund', $reservation) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input
                            type="number"
                            name="deposit_refunded_amount"
                            min="0"
                            max="{{ number_format((float) $reservation->deposit_amount, 0, '.', '') }}"
                            step="1"
                            value="{{ number_format((float) $reservation->deposit_amount, 0, '.', '') }}"
                            title="Refund amount (MMK)"
                            class="w-28 rounded-xl border border-stone-300/80 bg-white/75 px-3 py-2 text-xs text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                        >
                        <input
                            type="text"
                            name="refund_notes"
                            maxlength="500"
                            placeholder="Refund note (optional)"
                            class="w-44 rounded-xl border border-stone-300/80 bg-white/75 px-3 py-2 text-xs text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                        >
                        <button type="submit" class="admin-btn-info px-4 py-2 text-sm">
                            Record Refund
                        </button>
                    </form>
                @endif

                @if (in_array($reservation->status, [\App\Models\Reservation::STATUS_PENDING_REVIEW, \App\Models\Reservation::STATUS_CONFIRMED], true))
                    <form method="POST" action="{{ route('admin.reservations.cancel', $reservation) }}">
                        @csrf
                        <button type="submit" class="admin-btn-danger px-4 py-2 text-sm">
                            Cancel Booking
                        </button>
                    </form>
                @endif

                @if (! in_array($reservation->status, [\App\Models\Reservation::STATUS_CONFIRMED, \App\Models\Reservation::STATUS_SEATED], true))
                    <form method="POST" action="{{ route('admin.reservations.destroy', $reservation) }}"
                        onsubmit="return confirm('Permanently delete reservation {{ $reservation->booking_reference }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="admin-btn-danger px-4 py-2 text-sm">
                            Delete Reservation
                        </button>
                    </form>
                @endif
            </div>

            @if (in_array($reservation->status, [\App\Models\Reservation::STATUS_EXPIRED, \App\Models\Reservation::STATUS_COMPLETED, \App\Models\Reservation::STATUS_REJECTED, \App\Models\Reservation::STATUS_CANCELLED, \App\Models\Reservation::STATUS_NO_SHOW], true))
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    This reservation is <span class="font-semibold">{{ $reservation->statusLabel() }}</span>, so booking workflow actions are closed. You can delete it if it is no longer needed.
                </p>
            @endif

            @if (in_array($reservation->status, [\App\Models\Reservation::STATUS_PENDING_REVIEW, \App\Models\Reservation::STATUS_CONFIRMED], true))
                <form method="POST" action="{{ route('admin.reservations.reject', $reservation) }}" class="mt-4 flex flex-col gap-2 border-t border-stone-200 pt-4 sm:flex-row dark:border-stone-800">
                    @csrf
                    <input
                        type="text"
                        name="rejection_reason"
                        required
                        maxlength="500"
                        placeholder="Required rejection reason (e.g. Deposit amount mismatch)..."
                        class="flex-1 rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2 text-sm text-stone-900 outline-none focus:border-rose-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                    <button type="submit" class="admin-btn-danger px-4 py-2 text-sm">
                        Reject Booking
                    </button>
                </form>
            @endif
        </section>

        @if (in_array($reservation->status, [\App\Models\Reservation::STATUS_CONFIRMED, \App\Models\Reservation::STATUS_SEATED], true) || $reservation->mealVouchers->isNotEmpty())
            <section class="admin-glass-card p-5 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Meal Vouchers</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Vouchers apply to the guest's meal order (before tax), never to the reservation deposit.
                    </p>
                </div>

                @if ($reservation->mealVouchers->isNotEmpty())
                    <ul class="divide-y divide-stone-200/70 text-sm dark:divide-stone-800">
                        @foreach ($reservation->mealVouchers as $voucher)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <div>
                                    <span class="font-mono font-bold text-stone-900 dark:text-white">{{ $voucher->coupon_code }}</span>
                                    <span class="ml-2 text-xs text-slate-600 dark:text-slate-300">
                                        {{ $voucher->discount_type === 'percentage' ? number_format((float) $voucher->discount_value, 0).'%' : number_format((float) $voucher->discount_value, 0).' MMK' }} off
                                    </span>
                                </div>
                                <span class="text-xs font-semibold {{ $voucher->used_at ? 'text-emerald-600' : 'text-amber-600' }}">
                                    {{ $voucher->used_at ? 'Redeemed' : 'Unused' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if (in_array($reservation->status, [\App\Models\Reservation::STATUS_CONFIRMED, \App\Models\Reservation::STATUS_SEATED], true))
                    <form method="POST" action="{{ route('admin.reservations.meal-voucher', $reservation) }}" class="grid gap-3 border-t border-stone-200 pt-4 sm:grid-cols-2 lg:grid-cols-5 dark:border-stone-800">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Type</label>
                            <select name="discount_type" class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3 py-2 text-sm dark:border-stone-700 dark:bg-stone-800">
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed (MMK)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Value</label>
                            <input type="number" step="0.01" min="0.01" name="discount_value" required placeholder="e.g. 10" class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3 py-2 text-sm dark:border-stone-700 dark:bg-stone-800">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Min Order (MMK)</label>
                            <input type="number" step="0.01" min="0" name="minimum_order_amount" value="0" class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3 py-2 text-sm dark:border-stone-700 dark:bg-stone-800">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Valid Days</label>
                            <input type="number" min="1" max="365" name="validity_days" value="7" required class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3 py-2 text-sm dark:border-stone-700 dark:bg-stone-800">
                        </div>
                        <div class="flex flex-col justify-end gap-2">
                            <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                                <input type="checkbox" name="restrict_to_reservation" value="1" checked class="rounded border-stone-300 text-orange-500">
                                <span>Lock to this reservation</span>
                            </label>
                            <button type="submit" class="admin-btn-primary justify-center py-2 text-xs">
                                Issue Meal Voucher
                            </button>
                        </div>
                    </form>
                @endif
            </section>
        @endif
    </div>

    <script>
        window.rmSubscribeAdminReload?.([
            { type: 'private', channel: 'admin.reservations', events: ['.reservation.updated'] },
        ]);
    </script>
@endsection
