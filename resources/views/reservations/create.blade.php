<x-menu-layout :title="'Reserve a Table · ' . \App\Models\Setting::siteName()">
    <main class="mx-auto w-full max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-stone-900 dark:text-white sm:text-3xl">
                    Reserve a Table
                </h1>
                <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                    Choose your party size, date, and time slot to see available tables.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('home') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-700 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300">
                    &larr; Back to Menu
                </a>
                <a href="{{ route('reservations.lookup') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-700 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300">
                    Find Existing Booking
                </a>
            </div>
        </div>

        @if (! $enabled)
            <div class="client-glass-card p-6 text-center">
                <p class="text-base font-semibold text-stone-900 dark:text-white">Online reservations are currently unavailable.</p>
                <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">Please check back later or contact the restaurant directly.</p>
            </div>
        @else
            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50/90 p-4 text-sm text-red-800 dark:border-red-900/50 dark:bg-red-950/60 dark:text-red-300">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('reservations.store') }}" enctype="multipart/form-data" class="space-y-6" id="reservation-booking-form">
                @csrf

                {{-- Step 1: Party, Date & Time --}}
                <section class="client-glass-card relative z-20 p-5 sm:p-6">
                    <h2 class="text-base font-bold text-stone-900 dark:text-white">1. Party Size, Date, Time &amp; Duration</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="res-party-size" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                Party Size <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="res-party-size"
                                name="party_size"
                                type="number"
                                min="1"
                                max="50"
                                value="{{ old('party_size', $partySize) }}"
                                required
                                class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100"
                            >
                        </div>

                        <div>
                            <label for="res-date" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                Date <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="res-date"
                                name="reservation_date"
                                type="date"
                                min="{{ now()->toDateString() }}"
                                value="{{ old('reservation_date', $selectedDate) }}"
                                required
                                class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm font-medium text-stone-800 outline-none transition [color-scheme:light] hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:[color-scheme:dark] dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                            >
                        </div>

                        <div>
                            @php
                                $activeSlotValue = (string) old('time_slot', $selectedSlot);
                                $activeSlotObj = collect($slots)->firstWhere('value', $activeSlotValue);
                                $activeSlotLabel = $activeSlotObj['label'] ?? (empty($slots) ? 'No remaining slots today' : 'Select time slot');
                            @endphp
                            <label id="res-slot-label" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                Time Slot <span class="text-red-500">*</span>
                            </label>
                            <div class="relative" id="res-slot-dropdown">
                                <input id="res-slot" type="hidden" name="time_slot" value="{{ $activeSlotValue }}" required>
                                <button
                                    type="button"
                                    id="res-slot-trigger"
                                    @disabled(empty($slots))
                                    aria-labelledby="res-slot-label"
                                    aria-haspopup="listbox"
                                    aria-expanded="false"
                                    class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-left text-sm font-medium text-stone-800 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 disabled:cursor-not-allowed disabled:opacity-60 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                                >
                                    <span class="truncate" id="res-slot-trigger-label">{{ $activeSlotLabel }}</span>
                                    <svg class="h-4 w-4 shrink-0 text-orange-500 transition-transform duration-150" id="res-slot-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <div
                                    id="res-slot-menu"
                                    role="listbox"
                                    class="absolute left-0 right-0 z-30 mt-1.5 hidden max-h-56 overflow-y-auto rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                                >
                                    @forelse ($slots as $idx => $slot)
                                        @php $isSlotActive = $activeSlotValue === $slot['value']; @endphp
                                        <button
                                            type="button"
                                            role="option"
                                            data-slot-value="{{ $slot['value'] }}"
                                            data-slot-label="{{ $slot['label'] }}"
                                            aria-selected="{{ $isSlotActive ? 'true' : 'false' }}"
                                            class="{{ $idx > 0 ? 'mt-0.5 ' : '' }}flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $isSlotActive ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                        >
                                            <span>{{ $slot['label'] }}</span>
                                        </button>
                                    @empty
                                        <p class="px-3 py-2 text-xs text-stone-500 dark:text-stone-400">No remaining slots today</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <div>
                            @php
                                $activeDuration = (int) old('duration_minutes', $duration);
                            @endphp
                            <label id="res-duration-label" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                Duration <span class="text-red-500">*</span>
                            </label>
                            <div class="relative" id="res-duration-dropdown">
                                <input id="res-duration" type="hidden" name="duration_minutes" value="{{ $activeDuration }}" required>
                                <button
                                    type="button"
                                    id="res-duration-trigger"
                                    aria-labelledby="res-duration-label"
                                    aria-haspopup="listbox"
                                    aria-expanded="false"
                                    class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-left text-sm font-medium text-stone-800 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                                >
                                    <span class="truncate" id="res-duration-trigger-label">{{ $activeDuration }} minutes</span>
                                    <svg class="h-4 w-4 shrink-0 text-orange-500 transition-transform duration-150" id="res-duration-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                                <div
                                    id="res-duration-menu"
                                    role="listbox"
                                    class="absolute left-0 right-0 z-30 mt-1.5 hidden max-h-56 overflow-y-auto rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                                >
                                    @foreach ($availableDurations as $idx => $durOption)
                                        @php $isDurActive = (int) $durOption === $activeDuration; @endphp
                                        <button
                                            type="button"
                                            role="option"
                                            data-duration-value="{{ $durOption }}"
                                            data-duration-label="{{ $durOption }} minutes"
                                            aria-selected="{{ $isDurActive ? 'true' : 'false' }}"
                                            class="{{ $idx > 0 ? 'mt-0.5 ' : '' }}flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $isDurActive ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                        >
                                            <span>{{ $durOption }} minutes</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Step 2: Suitable Available Tables --}}
                <section class="client-glass-card p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-stone-900 dark:text-white">2. Choose an Available Table</h2>
                            <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">
                                Only tables seating your party and free for <span data-res-duration-display>{{ $duration }}</span> min (+{{ $buffer }} min reset buffer) are shown.
                            </p>
                        </div>
                        <span id="res-tables-count" class="rounded-full bg-orange-50 px-2.5 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                            {{ $availableTables->count() }} available
                        </span>
                    </div>

                    <div id="res-tables-grid" class="mt-4 grid gap-3 sm:grid-cols-3">
                        @forelse ($availableTables as $table)
                            <label class="cursor-pointer">
                                <input
                                    type="radio"
                                    name="table_id"
                                    value="{{ $table->id }}"
                                    data-table-label="Table {{ $table->name }} ({{ $table->capacity }} seats)"
                                    @checked((string) old('table_id') === (string) $table->id)
                                    class="peer sr-only"
                                    required
                                >
                                <div class="rounded-2xl border border-stone-200 bg-white/80 p-4 transition hover:border-orange-300 peer-checked:border-orange-500 peer-checked:bg-orange-50/70 peer-checked:ring-2 peer-checked:ring-orange-500/25 dark:border-stone-700 dark:bg-stone-800/70 dark:peer-checked:border-orange-400 dark:peer-checked:bg-orange-500/15">
                                    <p class="text-sm font-bold text-stone-900 dark:text-white">Table {{ $table->name }}</p>
                                    <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">
                                        {{ $table->capacity }} {{ $table->capacity === 1 ? 'seat' : 'seats' }}
                                    </p>
                                </div>
                            </label>
                        @empty
                            <div class="sm:col-span-3 rounded-xl border border-dashed border-stone-300 p-5 text-center text-sm text-stone-500 dark:border-stone-700 dark:text-stone-400">
                                {{ $depositError ?: 'No tables are available for this party size and time slot. Try another time or date.' }}
                            </div>
                        @endforelse
                    </div>
                </section>

                {{-- Step 3: Policy Summary, Guest Info & Deposit --}}
                <section class="client-glass-card p-5 sm:p-6 space-y-5">
                    <h2 class="text-base font-bold text-stone-900 dark:text-white">3. Guest Details &amp; Booking Summary</h2>

                    <div data-res-deposit-error-banner class="{{ $matchedRule ? 'hidden ' : '' }}rounded-2xl border border-rose-200 bg-rose-50/80 p-4 text-xs text-rose-800 space-y-1 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
                        <p class="font-bold uppercase tracking-wider">Booking Unavailable for Selected Size / Duration</p>
                        <p data-res-deposit-error-text>{{ $depositError }}</p>
                        @if ($contactPhone || $contactEmail)
                            <p class="pt-1 font-semibold">
                                Contact Restaurant:
                                @if ($contactPhone) {{ $contactPhone }} @endif
                                @if ($contactPhone && $contactEmail) &middot; @endif
                                @if ($contactEmail) {{ $contactEmail }} @endif
                            </p>
                        @endif
                    </div>

                    <div data-res-terms-card class="{{ $matchedRule ? '' : 'hidden ' }}rounded-2xl border border-orange-200/80 bg-orange-50/60 p-4 text-xs space-y-1.5 dark:border-orange-500/25 dark:bg-orange-500/10">
                        <p class="font-bold uppercase tracking-wider text-orange-800 dark:text-orange-300">Reservation Terms</p>
                        <p class="text-stone-700 dark:text-stone-200">
                            <span class="font-semibold">Duration:</span> <span data-res-duration-display>{{ $duration }}</span> minutes
                            &nbsp;·&nbsp;
                            <span class="font-semibold">Fixed Deposit:</span>
                            <span data-res-deposit-display>{{ number_format((float) ($depositAmount ?? 0), 0) }} MMK</span>
                            <span data-res-rule-label class="text-stone-500 dark:text-stone-400">
                                @if ($matchedRule) ({{ $matchedRule->displayLabel() }}) @endif
                            </span>
                            &nbsp;·&nbsp;
                            <span class="font-semibold">Pending Hold:</span> {{ $holdExpiry }} minutes
                        </p>
                        <p class="text-stone-600 dark:text-stone-300">
                            <span class="font-semibold">Bill Policy:</span>
                            {{ $billPolicy === 'deduct_from_final_bill' ? 'Deposit is deducted from your final dining bill upon arrival.' : 'Deposit is a separate reservation fee and not deducted from food orders.' }}
                        </p>
                        <p class="text-stone-600 dark:text-stone-300">
                            <span class="font-semibold">Cancellation / No-Show:</span> {{ $cancellationPolicy }}
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="res-customer-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                Your Name <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="res-customer-name"
                                name="customer_name"
                                type="text"
                                value="{{ old('customer_name') }}"
                                required
                                placeholder="e.g. Aung Aung"
                                class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100"
                            >
                        </div>
                        <div>
                            <label for="res-customer-phone" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                Phone Number <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="res-customer-phone"
                                name="customer_phone"
                                type="tel"
                                value="{{ old('customer_phone') }}"
                                required
                                placeholder="e.g. 09-XXXXXXXXX"
                                class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100"
                            >
                        </div>
                    </div>

                        <div data-res-mmqr-section class="{{ ($matchedRule && (float) ($depositAmount ?? 0) > 0) ? '' : 'hidden ' }}rounded-2xl border border-stone-200/80 bg-white/70 p-4 space-y-3 dark:border-stone-700 dark:bg-stone-800/60">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-stone-800 dark:text-stone-100">MMQR Deposit Payment (Optional Now, Required Before Confirmation)</p>
                                    <p class="text-[11px] text-stone-500 dark:text-stone-400">You can pay <span data-res-deposit-display>{{ number_format((float) ($depositAmount ?? 0), 0) }} MMK</span> now or on the next status page within {{ $holdExpiry }} minutes.</p>
                                </div>
                                <span data-res-deposit-display class="rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-bold text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">
                                    {{ number_format((float) ($depositAmount ?? 0), 0) }} MMK
                                </span>
                            </div>

                            @if ($paymentQrUrl)
                                <div class="flex justify-center rounded-xl border border-stone-200 bg-white p-3 dark:border-stone-700">
                                    <img src="{{ $paymentQrUrl }}" alt="MMQR Deposit Payment" class="max-h-44 w-auto rounded-lg object-contain">
                                </div>
                            @endif

                            <x-payment-wallet-box />

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="res-payment-ref" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                        Transaction ID (Numbers only, min 6 digits)
                                    </label>
                                    <input
                                        id="res-payment-ref"
                                        name="payment_reference"
                                        type="text"
                                        inputmode="numeric"
                                        pattern="[0-9]{6,120}"
                                        value="{{ old('payment_reference') }}"
                                        placeholder="e.g. 123456"
                                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100 dark:placeholder:text-stone-500"
                                    >
                                </div>
                                <div>
                                    <label for="res-payment-proof" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                        Payment Screenshot
                                    </label>
                                    <input
                                        id="res-payment-proof"
                                        name="payment_proof"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        class="block w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 outline-none transition file:mr-2.5 file:rounded-lg file:border-0 file:bg-orange-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-orange-700 hover:file:bg-orange-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-300 dark:file:bg-orange-500/20 dark:file:text-orange-300"
                                    >
                                </div>
                            </div>
                        </div>

                    <div>
                        <label for="res-notes" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                            Special Requests (Optional)
                        </label>
                        <input
                            id="res-notes"
                            name="notes"
                            type="text"
                            maxlength="1000"
                            value="{{ old('notes') }}"
                            placeholder="Birthday, high chair, quiet corner..."
                            class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100"
                        >
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" id="res-submit-btn" @disabled(!$matchedRule) class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-orange-500/25 transition hover:from-orange-600 hover:to-amber-600 disabled:cursor-not-allowed disabled:opacity-50">
                            Request Reservation Hold
                        </button>
                    </div>
                </section>
            </form>

            <script>
                (function () {
                    const partyInput = document.getElementById('res-party-size');
                    const dateInput = document.getElementById('res-date');
                    const slotSelect = document.getElementById('res-slot');
                    const slotDropdown = document.getElementById('res-slot-dropdown');
                    const slotTrigger = document.getElementById('res-slot-trigger');
                    const slotTriggerLabel = document.getElementById('res-slot-trigger-label');
                    const slotChevron = document.getElementById('res-slot-chevron');
                    const slotMenu = document.getElementById('res-slot-menu');
                    const durInput = document.getElementById('res-duration');
                    const durDropdown = document.getElementById('res-duration-dropdown');
                    const durTrigger = document.getElementById('res-duration-trigger');
                    const durTriggerLabel = document.getElementById('res-duration-trigger-label');
                    const durChevron = document.getElementById('res-duration-chevron');
                    const durMenu = document.getElementById('res-duration-menu');
                    const grid = document.getElementById('res-tables-grid');
                    const countEl = document.getElementById('res-tables-count');
                    const refInput = document.getElementById('res-payment-ref');
                    const submitBtn = document.getElementById('res-submit-btn');

                    const ACTIVE_SLOT_CLS = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition bg-orange-500 text-white';
                    const INACTIVE_SLOT_CLS = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300';

                    function closeSlotMenu() {
                        slotMenu?.classList.add('hidden');
                        slotTrigger?.setAttribute('aria-expanded', 'false');
                        slotChevron?.classList.remove('rotate-180');
                    }

                    function closeDurationMenu() {
                        durMenu?.classList.add('hidden');
                        durTrigger?.setAttribute('aria-expanded', 'false');
                        durChevron?.classList.remove('rotate-180');
                    }

                    slotTrigger?.addEventListener('click', (e) => {
                        e.stopPropagation();
                        if (slotTrigger.disabled) return;
                        closeDurationMenu();
                        const isOpen = !slotMenu?.classList.contains('hidden');
                        slotMenu?.classList.toggle('hidden', isOpen);
                        slotTrigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                        slotChevron?.classList.toggle('rotate-180', !isOpen);
                    });

                    durTrigger?.addEventListener('click', (e) => {
                        e.stopPropagation();
                        closeSlotMenu();
                        const isOpen = !durMenu?.classList.contains('hidden');
                        durMenu?.classList.toggle('hidden', isOpen);
                        durTrigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                        durChevron?.classList.toggle('rotate-180', !isOpen);
                    });

                    slotMenu?.addEventListener('click', (e) => {
                        const btn = e.target.closest('[data-slot-value]');
                        if (!btn) return;
                        const nextVal = btn.dataset.slotValue || '';
                        const nextLabel = btn.dataset.slotLabel || nextVal;
                        if (slotSelect) slotSelect.value = nextVal;
                        if (slotTriggerLabel) slotTriggerLabel.textContent = nextLabel;
                        Array.from(slotMenu.querySelectorAll('[data-slot-value]')).forEach((opt, idx) => {
                            const active = opt === btn;
                            opt.setAttribute('aria-selected', active ? 'true' : 'false');
                            opt.className = `${idx > 0 ? 'mt-0.5 ' : ''}${active ? ACTIVE_SLOT_CLS : INACTIVE_SLOT_CLS}`;
                        });
                        closeSlotMenu();
                        refreshAvailability(true);
                    });

                    durMenu?.addEventListener('click', (e) => {
                        const btn = e.target.closest('[data-duration-value]');
                        if (!btn) return;
                        const nextVal = btn.dataset.durationValue || '';
                        const nextLabel = btn.dataset.durationLabel || nextVal;
                        if (durInput) durInput.value = nextVal;
                        if (durTriggerLabel) durTriggerLabel.textContent = nextLabel;
                        Array.from(durMenu.querySelectorAll('[data-duration-value]')).forEach((opt, idx) => {
                            const active = opt === btn;
                            opt.setAttribute('aria-selected', active ? 'true' : 'false');
                            opt.className = `${idx > 0 ? 'mt-0.5 ' : ''}${active ? ACTIVE_SLOT_CLS : INACTIVE_SLOT_CLS}`;
                        });
                        closeDurationMenu();
                        refreshAvailability(true);
                    });

                    document.addEventListener('click', (e) => {
                        if (slotDropdown && !slotDropdown.contains(e.target)) closeSlotMenu();
                        if (durDropdown && !durDropdown.contains(e.target)) closeDurationMenu();
                    });
                    document.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape') {
                            closeSlotMenu();
                            closeDurationMenu();
                        }
                    });

                    if (refInput) {
                        refInput.addEventListener('input', () => {
                            refInput.value = (refInput.value || '').replace(/\D+/g, '');
                        });
                    }

                    async function refreshAvailability(keepSlot = true) {
                        const party = partyInput?.value || 2;
                        const date = dateInput?.value || '';
                        const slot = keepSlot ? (slotSelect?.value || '') : '';
                        const durationMinutes = durInput?.value || '';
                        if (!date) return;

                        const params = new URLSearchParams({
                            party_size: party,
                            date,
                            time_slot: slot,
                            duration_minutes: durationMinutes,
                        });
                        const res = await fetch(`{{ route('reservations.availability') }}?${params.toString()}`, {
                            headers: { Accept: 'application/json' },
                        });
                        if (!res.ok) return;
                        const data = await res.json();

                        if (slotSelect && slotMenu && slotTrigger && slotTriggerLabel) {
                            const prev = data.selected_slot || '';
                            slotSelect.value = prev;
                            const activeItem = data.slots.find((s) => s.value === prev);
                            slotTriggerLabel.textContent = activeItem ? activeItem.label : (data.slots.length ? 'Select time slot' : 'No remaining slots today');
                            slotTrigger.disabled = !data.slots.length;
                            slotMenu.innerHTML = data.slots.length
                                ? data.slots.map((s, idx) => {
                                    const active = s.value === prev;
                                    return `<button type="button" role="option" data-slot-value="${s.value}" data-slot-label="${s.label}" aria-selected="${active ? 'true' : 'false'}" class="${idx > 0 ? 'mt-0.5 ' : ''}${active ? ACTIVE_SLOT_CLS : INACTIVE_SLOT_CLS}"><span>${s.label}</span></button>`;
                                }).join('')
                                : '<p class="px-3 py-2 text-xs text-stone-500 dark:text-stone-400">No remaining slots today</p>';
                        }

                        document.querySelectorAll('[data-res-duration-display]').forEach((el) => {
                            el.textContent = String(data.duration_minutes || durationMinutes);
                        });

                        const errorBanner = document.querySelector('[data-res-deposit-error-banner]');
                        const errorTextEl = document.querySelector('[data-res-deposit-error-text]');
                        const termsCard = document.querySelector('[data-res-terms-card]');
                        const ruleLabelEl = document.querySelector('[data-res-rule-label]');
                        const matched = Boolean(data.deposit_rule_matched);

                        if (errorBanner) errorBanner.classList.toggle('hidden', matched);
                        if (errorTextEl) errorTextEl.textContent = data.deposit_error || '';
                        if (termsCard) termsCard.classList.toggle('hidden', !matched);
                        if (ruleLabelEl) ruleLabelEl.textContent = data.deposit_rule_label ? `(${data.deposit_rule_label})` : '';
                        if (submitBtn) submitBtn.disabled = !matched;

                        updateDepositDisplay(matched ? Number(data.deposit_amount || 0) : 0);

                        if (countEl) {
                            countEl.textContent = `${data.tables.length} available`;
                        }

                        if (grid) {
                            grid.innerHTML = data.tables.length
                                ? data.tables.map((t) => {
                                    const seatsLabel = Number(t.capacity) === 1 ? '1 seat' : `${t.capacity} seats`;
                                    return `
                                        <label class="cursor-pointer">
                                            <input type="radio" name="table_id" value="${t.id}" class="peer sr-only" required>
                                            <div class="rounded-2xl border border-stone-200 bg-white/80 p-4 transition hover:border-orange-300 peer-checked:border-orange-500 peer-checked:bg-orange-50/70 peer-checked:ring-2 peer-checked:ring-orange-500/25 dark:border-stone-700 dark:bg-stone-800/70 dark:peer-checked:border-orange-400 dark:peer-checked:bg-orange-500/15">
                                                <p class="text-sm font-bold text-stone-900 dark:text-white">Table ${t.name}</p>
                                                <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">${seatsLabel}</p>
                                            </div>
                                        </label>
                                    `;
                                }).join('')
                                : `<div class="sm:col-span-3 rounded-xl border border-dashed border-stone-300 p-5 text-center text-sm text-stone-500 dark:border-stone-700 dark:text-stone-400">
                                    ${data.deposit_error || 'No tables are available for this party size and time slot. Try another time or date.'}
                                   </div>`;
                        }
                    }

                    function updateDepositDisplay(amount) {
                        const formatted = `${Number(amount || 0).toLocaleString()} MMK`;
                        document.querySelectorAll('[data-res-deposit-display]').forEach((el) => {
                            el.textContent = formatted;
                        });
                        const mmqrSection = document.querySelector('[data-res-mmqr-section]');
                        if (mmqrSection) {
                            mmqrSection.classList.toggle('hidden', Number(amount || 0) <= 0);
                        }
                    }

                    partyInput?.addEventListener('change', () => refreshAvailability(true));
                    dateInput?.addEventListener('change', () => refreshAvailability(false));
                    slotSelect?.addEventListener('change', () => refreshAvailability(true));

                    // Events are only a prompt: always re-fetch the authoritative availability response.
                    if (window.Echo) {
                        window.Echo.channel('reservations.availability')
                            .listen('.availability.changed', () => refreshAvailability(true));
                        window.Echo.connector?.pusher?.connection?.bind('connected', () => refreshAvailability(true));
                    }
                })();
            </script>
        @endif
    </main>
</x-menu-layout>
