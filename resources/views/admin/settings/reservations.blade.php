@extends('admin.layouts.app')

@section('title', 'Reservation Settings | Admin Panel')
@section('page-title', 'Restaurant Settings')
@section('page-subtitle', 'Configure table booking duration, cleaning buffer, deposit, and hold expiry')

@section('content')
    <div class="w-full">
        @include('admin.settings._nav')

        <section class="admin-glass-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Table Reservation Policy &amp; Pricing</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Control online table reservations, slot duration, cleaning buffer, deposit amount, and pending-hold expiry.
            </p>

            <form method="POST" action="{{ route('admin.settings.reservations.update') }}" class="mt-5 grid gap-5 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="admin-glass-subcard flex cursor-pointer items-center justify-between gap-4 p-4">
                        <div>
                            <span class="block text-sm font-semibold text-stone-800 dark:text-stone-100">Enable Online Table Reservations</span>
                            <span class="block text-xs text-stone-500 dark:text-stone-400">
                                Allow customers to book tables online and pay booking deposits.
                            </span>
                        </div>
                        <input
                            type="checkbox"
                            name="reservation_enabled"
                            value="1"
                            @checked(old('reservation_enabled', $reservationEnabled))
                            class="h-5 w-5 rounded border-stone-300 text-orange-600 focus:ring-orange-500"
                        >
                    </label>
                </div>

                <div>
                    <label for="reservation_duration_minutes" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Reservation Duration (Minutes)
                    </label>
                    <input
                        id="reservation_duration_minutes"
                        name="reservation_duration_minutes"
                        type="number"
                        min="30"
                        max="360"
                        value="{{ old('reservation_duration_minutes', $durationMinutes) }}"
                        required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                    >
                </div>

                <div>
                    <label for="reservation_buffer_minutes" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Reset / Cleaning Buffer (Minutes)
                    </label>
                    <input
                        id="reservation_buffer_minutes"
                        name="reservation_buffer_minutes"
                        type="number"
                        min="0"
                        max="120"
                        value="{{ old('reservation_buffer_minutes', $bufferMinutes) }}"
                        required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                    >
                </div>

                <div>
                    @php
                        $depositModeOptions = [
                            'none' => 'No Deposit Required (0 MMK)',
                            'fixed' => 'Fixed Deposit per Booking',
                            'per_guest' => 'Per-Guest Deposit (Amount × Party Size)',
                            'per_table' => 'Per-Table Deposit (Uses Table Override or Default)',
                        ];
                        $selectedDepositMode = old('reservation_deposit_mode', $depositMode);
                        $selectedDepositModeLabel = $depositModeOptions[$selectedDepositMode] ?? 'Fixed Deposit per Booking';
                    @endphp
                    <label id="reservation_deposit_mode_label" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Deposit Calculation Mode
                    </label>
                    <div class="relative" data-orange-select>
                        <input id="reservation_deposit_mode" type="hidden" name="reservation_deposit_mode" value="{{ $selectedDepositMode }}" data-orange-select-input>
                        <button
                            type="button"
                            aria-labelledby="reservation_deposit_mode_label"
                            aria-haspopup="listbox"
                            aria-expanded="false"
                            data-orange-select-trigger
                            class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-left text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                        >
                            <span class="truncate" data-orange-select-label>{{ $selectedDepositModeLabel }}</span>
                            <svg class="h-4 w-4 shrink-0 text-orange-500 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div
                            role="listbox"
                            data-orange-select-menu
                            class="absolute left-0 right-0 z-30 mt-1.5 hidden overflow-hidden rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                        >
                            @foreach ($depositModeOptions as $optVal => $optText)
                                @php $isOptActive = $selectedDepositMode === $optVal; @endphp
                                <button
                                    type="button"
                                    role="option"
                                    data-orange-select-option="{{ $optVal }}"
                                    data-orange-select-text="{{ $optText }}"
                                    aria-selected="{{ $isOptActive ? 'true' : 'false' }}"
                                    class="{{ ! $loop->first ? 'mt-0.5 ' : '' }}flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $isOptActive ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                >
                                    <span>{{ $optText }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div>
                    <label for="reservation_deposit_amount" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Base / Default Deposit Amount (MMK)
                    </label>
                    <input
                        id="reservation_deposit_amount"
                        name="reservation_deposit_amount"
                        type="number"
                        step="1"
                        min="0"
                        value="{{ old('reservation_deposit_amount', number_format($depositAmount, 0, '.', '')) }}"
                        required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                    >
                </div>

                <div>
                    <label for="reservation_hold_expiry_minutes" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Pending Hold Expiry (Minutes)
                    </label>
                    <input
                        id="reservation_hold_expiry_minutes"
                        name="reservation_hold_expiry_minutes"
                        type="number"
                        min="5"
                        max="1440"
                        value="{{ old('reservation_hold_expiry_minutes', $holdExpiryMinutes) }}"
                        required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                    >
                </div>

                <div class="sm:col-span-2 lg:col-span-1">
                    @php
                        $billPolicyOptions = [
                            'deduct_from_final_bill' => 'Deducted from final dining bill upon arrival',
                            'separate_fee' => 'Separate reservation fee (kept separate from food orders)',
                        ];
                        $selectedBillPolicy = old('reservation_deposit_bill_policy', $depositBillPolicy);
                        $selectedBillPolicyLabel = $billPolicyOptions[$selectedBillPolicy] ?? 'Deducted from final dining bill upon arrival';
                    @endphp
                    <label id="reservation_deposit_bill_policy_label" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Deposit Effect on Final Bill
                    </label>
                    <div class="relative" data-orange-select>
                        <input id="reservation_deposit_bill_policy" type="hidden" name="reservation_deposit_bill_policy" value="{{ $selectedBillPolicy }}" data-orange-select-input>
                        <button
                            type="button"
                            aria-labelledby="reservation_deposit_bill_policy_label"
                            aria-haspopup="listbox"
                            aria-expanded="false"
                            data-orange-select-trigger
                            class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-left text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                        >
                            <span class="truncate" data-orange-select-label>{{ $selectedBillPolicyLabel }}</span>
                            <svg class="h-4 w-4 shrink-0 text-orange-500 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div
                            role="listbox"
                            data-orange-select-menu
                            class="absolute left-0 right-0 z-30 mt-1.5 hidden overflow-hidden rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                        >
                            @foreach ($billPolicyOptions as $optVal => $optText)
                                @php $isOptActive = $selectedBillPolicy === $optVal; @endphp
                                <button
                                    type="button"
                                    role="option"
                                    data-orange-select-option="{{ $optVal }}"
                                    data-orange-select-text="{{ $optText }}"
                                    aria-selected="{{ $isOptActive ? 'true' : 'false' }}"
                                    class="{{ ! $loop->first ? 'mt-0.5 ' : '' }}flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $isOptActive ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                >
                                    <span>{{ $optText }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label for="reservation_cancellation_policy" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Cancellation &amp; No-Show Policy
                    </label>
                    <textarea
                        id="reservation_cancellation_policy"
                        name="reservation_cancellation_policy"
                        rows="3"
                        maxlength="500"
                        required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                    >{{ old('reservation_cancellation_policy', $cancellationPolicy) }}</textarea>
                </div>

                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                        Save Reservation Settings
                    </button>
                </div>
            </form>
        </section>

        {{-- Reservation Deposits Rules --}}
        <section class="admin-glass-card mt-6 p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Reservation Deposits (Fixed Rules by Party Size &amp; Duration)</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Configure non-overlapping active rules. Each booking must match exactly one active rule based on party size and selected duration.
                    </p>
                </div>
                <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                    {{ $depositRules->where('is_active', true)->count() }} active
                </span>
            </div>

            <form method="POST" action="{{ route('admin.settings.reservations.rules.store') }}" class="grid gap-3 rounded-2xl border border-stone-200/70 bg-white/50 p-4 sm:grid-cols-6 dark:border-stone-700/70 dark:bg-stone-800/40">
                @csrf
                <div class="sm:col-span-2">
                    <label for="rule_label" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">Label (Optional)</label>
                    <input id="rule_label" name="label" type="text" maxlength="120" value="{{ old('label') }}" placeholder="e.g. Small Party 90m"
                        class="w-full rounded-xl border border-stone-300/80 bg-white/85 px-3 py-2 text-xs font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400">
                </div>
                <div>
                    <label for="rule_min" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">Min Guests</label>
                    <input id="rule_min" name="min_party_size" type="number" min="1" max="50" value="{{ old('min_party_size', 1) }}" required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/85 px-3 py-2 text-xs font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400">
                </div>
                <div>
                    <label for="rule_max" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">Max Guests</label>
                    <input id="rule_max" name="max_party_size" type="number" min="1" max="50" value="{{ old('max_party_size', 4) }}" required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/85 px-3 py-2 text-xs font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400">
                </div>
                <div>
                    <label for="rule_dur" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">Duration (Min)</label>
                    <input id="rule_dur" name="duration_minutes" type="number" min="30" max="360" value="{{ old('duration_minutes', 90) }}" required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/85 px-3 py-2 text-xs font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400">
                </div>
                <div>
                    <label for="rule_amt" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">Deposit (MMK)</label>
                    <input id="rule_amt" name="deposit_amount" type="number" min="0" step="1" value="{{ old('deposit_amount', 10000) }}" required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/85 px-3 py-2 text-xs font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400">
                </div>
                <div class="sm:col-span-6 flex flex-wrap items-center justify-between gap-2 pt-1">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-700 dark:text-stone-200">
                        <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-stone-300 text-orange-600 focus:ring-orange-500">
                        <span>Active</span>
                    </label>
                    <button type="submit" class="admin-btn-primary px-4 py-2 text-xs">+ Add Deposit Rule</button>
                </div>
            </form>

            <div class="space-y-2.5">
                @forelse ($depositRules as $rule)
                    <div class="admin-glass-subcard flex flex-col gap-3 p-3.5 lg:flex-row lg:items-center lg:justify-between">
                        <form method="POST" action="{{ route('admin.settings.reservations.rules.update', $rule) }}" class="grid flex-1 gap-2 sm:grid-cols-6 items-center">
                            @csrf
                            @method('PATCH')
                            <input type="text" name="label" value="{{ $rule->label }}" maxlength="120" placeholder="Rule label"
                                class="sm:col-span-2 rounded-lg border border-stone-300/80 bg-white/85 px-2.5 py-1.5 text-xs font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400">
                            <input type="number" name="min_party_size" min="1" max="50" value="{{ $rule->min_party_size }}" required title="Min guests"
                                class="rounded-lg border border-stone-300/80 bg-white/85 px-2.5 py-1.5 text-xs font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400">
                            <input type="number" name="max_party_size" min="1" max="50" value="{{ $rule->max_party_size }}" required title="Max guests"
                                class="rounded-lg border border-stone-300/80 bg-white/85 px-2.5 py-1.5 text-xs font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400">
                            <input type="number" name="duration_minutes" min="30" max="360" value="{{ $rule->duration_minutes }}" required title="Duration (min)"
                                class="rounded-lg border border-stone-300/80 bg-white/85 px-2.5 py-1.5 text-xs font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400">
                            <div class="flex items-center gap-1.5">
                                <input type="number" name="deposit_amount" min="0" step="1" value="{{ number_format((float) $rule->deposit_amount, 0, '.', '') }}" required title="Deposit (MMK)"
                                    class="w-full rounded-lg border border-stone-300/80 bg-white/85 px-2.5 py-1.5 text-xs font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400">
                                <button type="submit" class="admin-btn-neutral shrink-0 px-2.5 py-1.5 text-xs">Save</button>
                            </div>
                        </form>

                        <div class="flex items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $rule->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-stone-200 text-stone-600 dark:bg-stone-800 dark:text-stone-400' }}">
                                {{ $rule->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            <form method="POST" action="{{ route('admin.settings.reservations.rules.toggle', $rule) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="admin-btn-neutral px-3 py-1.5 text-xs">
                                    {{ $rule->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-stone-300 p-5 text-center text-xs text-stone-500 dark:border-stone-700 dark:text-stone-400">
                        No deposit rules configured yet. Add at least one active rule so customers can book tables online.
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dropdowns = Array.from(document.querySelectorAll('[data-orange-select]'));
            if (!dropdowns.length) return;

            const ACTIVE_CLS = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition bg-orange-500 text-white';
            const INACTIVE_CLS = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300';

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
                const labelEl = dd.querySelector('[data-orange-select-label]');
                const chevron = dd.querySelector('[data-orange-select-chevron]');
                const options = Array.from(dd.querySelectorAll('[data-orange-select-option]'));

                trigger?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isOpen = !menu.classList.contains('hidden');
                    closeAll(dd);
                    menu.classList.toggle('hidden', isOpen);
                    trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                    chevron?.classList.toggle('rotate-180', !isOpen);
                });

                options.forEach((optBtn) => {
                    optBtn.addEventListener('click', () => {
                        const nextVal = optBtn.dataset.orangeSelectOption ?? '';
                        const nextText = optBtn.dataset.orangeSelectText || optBtn.textContent?.trim() || '';
                        if (input) input.value = nextVal;
                        if (labelEl) labelEl.textContent = nextText;
                        options.forEach((btn, idx) => {
                            const active = btn === optBtn;
                            btn.setAttribute('aria-selected', active ? 'true' : 'false');
                            btn.className = `${idx > 0 ? 'mt-0.5 ' : ''}${active ? ACTIVE_CLS : INACTIVE_CLS}`;
                        });
                        closeAll();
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
