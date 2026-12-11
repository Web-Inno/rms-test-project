@extends('admin.layouts.app')

@section('title', 'Reservations | Admin Panel')
@section('page-title', 'Table Reservations')
@section('page-subtitle', 'Review booking deposits, check in arriving guests, and manage upcoming tables')

@section('content')
    @php
        $reservationFilters = [
            'timeframe' => [
                'defaultLabel' => 'Upcoming',
                'value' => $timeframe,
                'defaultValue' => 'upcoming',
                'options' => [
                    'upcoming' => 'Upcoming',
                    'today' => 'Today',
                    'past' => 'Past',
                    'all' => 'All Dates',
                ],
            ],
            'status' => [
                'defaultLabel' => 'All Statuses',
                'value' => $status,
                'defaultValue' => '',
                'options' => [
                    '' => 'All Statuses',
                    'pending_review' => 'Awaiting Review',
                    'confirmed' => 'Confirmed',
                    'seated' => 'Seated',
                    'completed' => 'Completed',
                    'rejected' => 'Rejected',
                    'cancelled' => 'Cancelled',
                    'expired' => 'Expired',
                    'no_show' => 'No-Show',
                ],
            ],
            'deposit_status' => [
                'defaultLabel' => 'All Deposits',
                'value' => $depositStatus,
                'defaultValue' => '',
                'options' => [
                    '' => 'All Deposits',
                    'pending_review' => 'Pending Review',
                    'paid' => 'Paid',
                    'refund_pending' => 'Refund Pending',
                    'refunded' => 'Refunded',
                    'rejected' => 'Rejected',
                    'not_required' => 'Not Required',
                ],
            ],
        ];
        $hasActiveFilters = filled($search) || $timeframe !== 'upcoming' || filled($status) || filled($depositStatus);
    @endphp

    <div class="space-y-5">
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

        {{-- Filters & Settings Shortcut --}}
        <section class="admin-glass-card relative z-20 flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between">
            <form method="GET" action="{{ route('admin.reservations.index') }}" role="search" class="flex flex-1 flex-wrap items-center gap-2">
                <label for="reservation-search" class="sr-only">Search reservations</label>
                <input
                    id="reservation-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Search ref, guest, phone, table..."
                    class="min-w-[180px] flex-1 sm:max-w-xs rounded-xl border border-stone-200/80 bg-white/80 px-3.5 py-2 text-sm text-stone-800 backdrop-blur outline-none transition placeholder:text-stone-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400"
                >

                @foreach ($reservationFilters as $filterKey => $filter)
                    @php
                        $currentVal = (string) ($filter['value'] ?? '');
                        $currentLabel = $filter['options'][$currentVal] ?? $filter['defaultLabel'];
                        $isSelected = $currentVal !== (string) $filter['defaultValue'];
                    @endphp
                    <div class="relative" data-orange-select>
                        <input type="hidden" name="{{ $filterKey }}" value="{{ $currentVal }}" data-orange-select-input>
                        <button
                            type="button"
                            data-orange-select-trigger
                            aria-haspopup="listbox"
                            aria-expanded="false"
                            class="inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-sm font-medium backdrop-blur outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 {{ $isSelected ? 'border-orange-400/80 bg-orange-50/90 text-orange-700 dark:border-orange-500/50 dark:bg-orange-500/15 dark:text-orange-300' : 'border-stone-200/80 bg-white/80 text-stone-700 hover:border-orange-300 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:hover:border-orange-500/40' }}"
                        >
                            <span>{{ $currentLabel }}</span>
                            <svg class="h-4 w-4 text-orange-500 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div
                            data-orange-select-menu
                            role="listbox"
                            class="absolute left-0 z-30 mt-1.5 hidden min-w-[180px] overflow-hidden rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                        >
                            @foreach ($filter['options'] as $optValue => $optLabel)
                                @php $activeOpt = $currentVal === (string) $optValue; @endphp
                                <button
                                    type="button"
                                    role="option"
                                    data-orange-select-option="{{ $optValue }}"
                                    class="{{ ! $loop->first ? 'mt-0.5 ' : '' }}flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $activeOpt ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                >
                                    <span>{{ $optLabel }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <button type="submit" class="inline-flex items-center rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1">
                    Filter
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('admin.reservations.index') }}" class="rounded-xl px-3 py-2 text-xs font-semibold text-orange-600 transition hover:bg-orange-50 dark:text-orange-400 dark:hover:bg-orange-500/15">
                        Reset
                    </a>
                @endif
            </form>

            <a
                href="{{ route('admin.settings.reservations') }}"
                title="Reservation Settings"
                class="admin-btn-neutral h-auto shrink-0 px-3.5 py-2 text-xs sm:text-sm"
            >
                <svg class="h-4 w-4 text-orange-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3a1.7 1.7 0 013.4 0 1.7 1.7 0 002.6 1.1 1.7 1.7 0 012.4 2.4 1.7 1.7 0 001.1 2.6 1.7 1.7 0 010 3.4 1.7 1.7 0 00-1.1 2.6 1.7 1.7 0 01-2.4 2.4 1.7 1.7 0 00-2.6 1.1 1.7 1.7 0 01-3.4 0 1.7 1.7 0 00-2.6-1.1 1.7 1.7 0 01-2.4-2.4 1.7 1.7 0 00-1.1-2.6 1.7 1.7 0 010-3.4 1.7 1.7 0 001.1-2.6 1.7 1.7 0 012.4-2.4 1.7 1.7 0 002.6-1.1z" />
                    <circle cx="12" cy="12" r="3" />
                </svg>
                <span>Reservation Settings</span>
            </a>
        </section>

        {{-- Table --}}
        <section class="admin-glass-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-orange-200/40 dark:divide-stone-800">
                    <thead class="admin-table-head">
                        <tr>
                            <th class="px-4 py-3 text-left">Booking</th>
                            <th class="px-4 py-3 text-left">Guest</th>
                            <th class="px-4 py-3 text-left">Table &amp; Party</th>
                            <th class="px-4 py-3 text-left">Time Slot</th>
                            <th class="px-4 py-3 text-left">Deposit</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="admin-table-body text-sm">
                        @forelse ($reservations as $res)
                            <tr class="admin-table-row">
                                <td class="px-4 py-3 font-bold text-stone-900 dark:text-white">
                                    {{ $res->booking_reference }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-stone-900 dark:text-white">{{ $res->customer_name }}</p>
                                    <p class="text-xs text-stone-500 dark:text-stone-400">{{ $res->customer_phone }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-stone-900 dark:text-white">Table {{ $res->table?->name }}</p>
                                    <p class="text-xs text-stone-500 dark:text-stone-400">{{ $res->party_size }} guests</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-stone-700 dark:text-stone-300">
                                    <p class="font-semibold">{{ $res->start_time->format('M j, Y') }}</p>
                                    <p>{{ $res->start_time->format('g:i A') }} &ndash; {{ $res->end_time->format('g:i A') }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <p class="font-semibold text-stone-900 dark:text-white">{{ number_format((float) $res->deposit_amount, 0) }} MMK</p>
                                    <p class="text-stone-500 dark:text-stone-400">{{ $res->depositStatusLabel() }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <span class="inline-flex rounded-full bg-orange-50 px-2.5 py-0.5 font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                                        {{ $res->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.reservations.show', $res) }}" class="admin-btn-info px-3 py-1.5 text-xs">
                                            Manage
                                        </a>
                                        @if (! in_array($res->status, [\App\Models\Reservation::STATUS_CONFIRMED, \App\Models\Reservation::STATUS_SEATED], true))
                                            <form method="POST" action="{{ route('admin.reservations.destroy', $res) }}"
                                                onsubmit="return confirm('Delete reservation {{ $res->booking_reference }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="admin-btn-danger px-3 py-1.5 text-xs">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-stone-500 dark:text-stone-400">
                                    No reservations match the current filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($reservations->hasPages())
                <div class="border-t border-orange-200/40 px-4 py-3 dark:border-stone-800">
                    {{ $reservations->links() }}
                </div>
            @endif
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dropdowns = Array.from(document.querySelectorAll('[data-orange-select]'));
            if (!dropdowns.length) return;

            const closeAll = (except = null) => {
                dropdowns.forEach((dd) => {
                    if (dd === except) return;
                    dd.querySelector('[data-orange-select-menu]')?.classList.add('hidden');
                    dd.querySelector('[data-orange-select-trigger]')?.setAttribute('aria-expanded', 'false');
                    dd.querySelector('[data-orange-select-chevron]')?.classList.remove('rotate-180');
                });
            };

            dropdowns.forEach((dd) => {
                const trigger = dd.querySelector('[data-orange-select-trigger]');
                const menu = dd.querySelector('[data-orange-select-menu]');
                const input = dd.querySelector('[data-orange-select-input]');
                const chevron = dd.querySelector('[data-orange-select-chevron]');
                const form = dd.closest('form');

                trigger?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isOpen = !menu.classList.contains('hidden');
                    closeAll(dd);
                    menu.classList.toggle('hidden', isOpen);
                    trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                    chevron?.classList.toggle('rotate-180', !isOpen);
                });

                dd.querySelectorAll('[data-orange-select-option]').forEach((optBtn) => {
                    optBtn.addEventListener('click', () => {
                        if (input) input.value = optBtn.dataset.orangeSelectOption ?? '';
                        form?.submit();
                    });
                });
            });

            document.addEventListener('click', () => closeAll());
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAll();
            });
        });
    </script>
@endsection
