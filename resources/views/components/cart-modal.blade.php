@props([
    'tableName' => null,
    'tableToken' => null,
    'hasActiveSession' => false,
])

@php
    $paymentQrUrl = \App\Models\Setting::paymentQrUrl();
    $storeIsOpen = \App\Models\Setting::isStoreOpen();
    $deliveryEnabled = \App\Models\Setting::isDeliveryEnabled();
    $deliveryFee = \App\Models\Setting::deliveryFee();
    $minDeliveryOrder = \App\Models\Setting::minDeliveryOrder();
    $taxEnabled = \App\Models\Setting::isTaxEnabled();
    $taxRate = \App\Models\Setting::taxRate();
    $activeDeliveryAreas = \App\Models\DeliveryArea::active()->orderBy('name')->get(['id', 'name']);
    $deliveryAvailable = $deliveryEnabled && $activeDeliveryAreas->isNotEmpty();
    $defaultOrderType = $deliveryAvailable ? 'delivery' : 'pickup';
@endphp

{{-- Slide-Over Cart Drawer (from right, all screen sizes) --}}
<div
    id="cart-drawer"
    class="fixed inset-0 z-50 hidden"
    role="dialog"
    aria-modal="true"
    aria-label="Your order cart"
    aria-hidden="true"
>
    <div
        id="cart-drawer-backdrop"
        class="fixed inset-0 bg-stone-900/50 backdrop-blur-sm opacity-0 transition-opacity duration-300"
        data-cart-backdrop
    ></div>

    <aside
        id="cart-drawer-panel"
        class="fixed inset-y-0 right-0 z-10 flex h-full w-full max-w-md translate-x-full flex-col border-l border-orange-200/60 bg-white/85 shadow-2xl backdrop-blur-2xl transition-transform duration-300 ease-out dark:border-orange-500/20 dark:bg-stone-900/85 dark:text-stone-100"
        data-cart-container="drawer"
        data-has-active-session="{{ $hasActiveSession ? '1' : '0' }}"
        data-store-open="{{ $storeIsOpen ? '1' : '0' }}"
        data-delivery-enabled="{{ $deliveryEnabled ? '1' : '0' }}"
        data-has-delivery-areas="{{ $activeDeliveryAreas->isNotEmpty() ? '1' : '0' }}"
        data-delivery-fee="{{ number_format($deliveryFee, 2, '.', '') }}"
        data-min-delivery-order="{{ number_format($minDeliveryOrder, 2, '.', '') }}"
        data-tax-enabled="{{ $taxEnabled ? '1' : '0' }}"
        data-tax-rate="{{ number_format($taxRate, 2, '.', '') }}"
    >
        <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4 dark:border-stone-800">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-bold text-stone-900 dark:text-white">Your Order</h2>
                    <span class="rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-stone-600 dark:bg-stone-800 dark:text-stone-300" data-cart-step-badge>
                        Step 1 of 2
                    </span>
                </div>
                @if ($tableName)
                    <p class="text-xs font-medium text-orange-600 dark:text-orange-400">Table {{ $tableName }} · Dine-In</p>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <span
                    class="inline-flex items-center rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300"
                    data-cart-count-badge
                >
                    0 items
                </span>
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100"
                    data-cart-close
                    aria-label="Close cart"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        @unless ($storeIsOpen)
            <div class="mx-5 mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                The restaurant is currently closed for new online orders. Please check back during operating hours.
            </div>
        @endunless

        <div
            class="mx-5 mt-4 hidden rounded-xl border px-4 py-3 text-sm font-medium"
            data-cart-feedback
            role="status"
            aria-live="polite"
        ></div>

        <div
            class="mx-5 mt-4 hidden rounded-2xl border border-stone-200 bg-stone-50 p-4 dark:border-stone-700/80 dark:bg-stone-800/70"
            data-order-tracker
            aria-live="polite"
        >
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Live Order Status</p>
                    <p class="mt-0.5 text-sm font-bold text-stone-900 dark:text-white" data-order-number></p>
                </div>
                <span
                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                    data-order-status-badge
                ></span>
            </div>
            <p class="mt-2 text-xs text-stone-600 dark:text-stone-300" data-order-status-message></p>
            <div class="mt-3 flex items-center justify-between gap-2">
                <a
                    href="{{ route('orders.lookup') }}"
                    class="text-xs font-semibold text-orange-600 hover:underline dark:text-orange-400"
                >
                    Order Lookup
                </a>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:bg-stone-700"
                        data-order-refresh
                    >
                        Refresh
                    </button>
                    <button
                        type="button"
                        class="rounded-lg px-2.5 py-1 text-xs font-medium text-stone-500 hover:bg-stone-200/60 hover:text-stone-800 dark:text-stone-400 dark:hover:bg-stone-700/60 dark:hover:text-stone-200"
                        data-order-dismiss
                    >
                        Dismiss
                    </button>
                </div>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto px-5 py-4">
            <div data-cart-step="1">
                <div data-cart-items></div>

                <div class="mt-5 space-y-4 border-t border-stone-200 pt-4 dark:border-stone-800" data-checkout-fields>
                @if (empty($tableToken))
                    <div>
                        <label id="cart-order-type-label" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                            Order Type
                        </label>
                        <div class="relative" data-cart-orange-select>
                            <input id="cart-order-type" type="hidden" value="{{ $defaultOrderType }}" data-cart-order-type data-orange-select-input>
                            <button
                                type="button"
                                aria-labelledby="cart-order-type-label"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                data-orange-select-trigger
                                class="flex w-full items-center justify-between rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm font-medium text-stone-800 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                            >
                                <span data-orange-select-label>{{ $deliveryAvailable ? 'Home Delivery' : 'Counter Pickup' }}</span>
                                <svg class="h-4 w-4 text-orange-500 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div
                                role="listbox"
                                data-orange-select-menu
                                class="absolute left-0 right-0 z-30 mt-1.5 hidden overflow-hidden rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                            >
                                @if ($deliveryAvailable)
                                    <button
                                        type="button"
                                        role="option"
                                        data-orange-select-option="delivery"
                                        data-orange-select-text="Home Delivery"
                                        class="flex w-full items-center justify-between rounded-xl bg-orange-500 px-3 py-2 text-left text-xs font-medium text-white transition"
                                    >
                                        <span>Home Delivery</span>
                                    </button>
                                @endif
                                <button
                                    type="button"
                                    role="option"
                                    data-orange-select-option="pickup"
                                    data-orange-select-text="Counter Pickup"
                                    class="{{ $deliveryAvailable ? 'mt-0.5 flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium text-stone-700 transition hover:bg-orange-50 hover:text-orange-700 dark:text-stone-200 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' : 'flex w-full items-center justify-between rounded-xl bg-orange-500 px-3 py-2 text-left text-xs font-medium text-white transition' }}"
                                >
                                    <span>Counter Pickup</span>
                                </button>
                            </div>
                        </div>
                        @unless ($deliveryAvailable)
                            <p class="mt-1.5 rounded-xl border border-amber-200/80 bg-amber-50/90 px-3 py-2 text-[11px] font-medium text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200" data-cart-delivery-unavailable-notice>
                                {{ ! $deliveryEnabled
                                    ? 'Home delivery is currently disabled. Counter pickup is available.'
                                    : 'Home delivery is currently unavailable because no delivery areas are active. Counter pickup is available.' }}
                            </p>
                        @endunless
                        @if ($deliveryAvailable && $minDeliveryOrder > 0)
                            <p class="mt-1 text-[11px] text-stone-500 dark:text-stone-400" data-cart-min-delivery-hint>
                                Minimum order for delivery: {{ number_format($minDeliveryOrder, 0) }} MMK
                            </p>
                        @endif
                    </div>

                    <div class="space-y-3" data-cart-customer-fields>
                        <div>
                            <label for="cart-customer-name" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                Your Name <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="cart-customer-name"
                                type="text"
                                data-cart-customer-name
                                placeholder="e.g. Aung Aung"
                                class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800 outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400"
                            >
                        </div>
                        <div>
                            <label for="cart-customer-phone" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                Phone Number <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="cart-customer-phone"
                                type="tel"
                                data-cart-customer-phone
                                placeholder="e.g. 09-XXXXXXXXX"
                                class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800 outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400"
                            >
                        </div>
                        <div class="space-y-2.5" data-cart-address-wrapper>
                            <div>
                                <label id="cart-delivery-area-label" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                    Delivery Area <span class="text-red-500">*</span>
                                </label>
                                <div class="relative" data-cart-orange-select data-cart-delivery-area-select>
                                    <input id="cart-delivery-area-id" type="hidden" value="" data-cart-delivery-area-id data-orange-select-input>
                                    <button
                                        type="button"
                                        @disabled($activeDeliveryAreas->isEmpty())
                                        aria-labelledby="cart-delivery-area-label"
                                        aria-haspopup="listbox"
                                        aria-expanded="false"
                                        data-orange-select-trigger
                                        class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-left text-sm font-medium text-stone-800 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 disabled:cursor-not-allowed disabled:opacity-60 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                                    >
                                        <span class="truncate" data-orange-select-label>
                                            {{ $activeDeliveryAreas->isEmpty() ? 'No active delivery areas' : 'Select delivery area' }}
                                        </span>
                                        <svg class="h-4 w-4 shrink-0 text-orange-500 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                    <div
                                        role="listbox"
                                        data-orange-select-menu
                                        class="absolute left-0 right-0 z-30 mt-1.5 hidden max-h-56 overflow-y-auto rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                                    >
                                        @foreach ($activeDeliveryAreas as $idx => $area)
                                            <button
                                                type="button"
                                                role="option"
                                                data-orange-select-option="{{ $area->id }}"
                                                data-orange-select-text="{{ $area->name }}"
                                                class="{{ $idx > 0 ? 'mt-0.5 ' : '' }}flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium text-stone-700 transition hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300"
                                            >
                                                <span class="truncate">{{ $area->name }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label for="cart-delivery-address" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                                    Street / Building / Directions <span class="text-red-500">*</span>
                                </label>
                                <textarea
                                    id="cart-delivery-address"
                                    rows="2"
                                    data-cart-delivery-address
                                    placeholder="House no., street, apartment, building, landmark..."
                                    class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800 outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400"
                                ></textarea>
                            </div>
                        </div>
                    </div>
                @else
                    <div>
                        <label id="cart-payment-method-label" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                            Payment Method
                        </label>
                        <div class="relative" data-cart-orange-select>
                            <input id="cart-payment-method" type="hidden" value="mmqr" data-cart-payment-method data-orange-select-input>
                            <button
                                type="button"
                                aria-labelledby="cart-payment-method-label"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                data-orange-select-trigger
                                class="flex w-full items-center justify-between rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm font-medium text-stone-800 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                            >
                                <span data-orange-select-label>MMQR Scan Payment</span>
                                <svg class="h-4 w-4 text-orange-500 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div
                                role="listbox"
                                data-orange-select-menu
                                class="absolute left-0 right-0 z-30 mt-1.5 hidden overflow-hidden rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                            >
                                <button
                                    type="button"
                                    role="option"
                                    data-orange-select-option="mmqr"
                                    data-orange-select-text="MMQR Scan Payment"
                                    class="flex w-full items-center justify-between rounded-xl bg-orange-500 px-3 py-2 text-left text-xs font-medium text-white transition"
                                >
                                    <span>MMQR Scan Payment</span>
                                </button>
                                <button
                                    type="button"
                                    role="option"
                                    data-orange-select-option="cash"
                                    data-orange-select-text="Pay at Counter / Cash"
                                    class="mt-0.5 flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium text-stone-700 transition hover:bg-orange-50 hover:text-orange-700 dark:text-stone-200 dark:hover:bg-orange-500/15 dark:hover:text-orange-300"
                                >
                                    <span>Pay at Counter / Cash</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="{{ $hasActiveSession ? '' : 'hidden' }}" data-cart-session-wrapper>
                        <label for="cart-session-code" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                            Table Session Code <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="cart-session-code"
                            type="text"
                            inputmode="numeric"
                            maxlength="8"
                            data-cart-session-code
                            placeholder="4-digit code from first device at this table"
                            class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800 outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400"
                        >
                        <p class="mt-1 text-[11px] text-stone-500 dark:text-stone-400" data-cart-session-hint>
                            This table has an active dining session. Enter the 4-digit code shown on the table's first order.
                        </p>
                    </div>
                @endif

                {{-- Coupon Section --}}
                <div class="rounded-2xl border border-orange-200 bg-orange-50/50 p-3.5 dark:border-orange-500/25 dark:bg-orange-500/10" data-cart-coupon-section>
                    <p class="mb-2 text-xs font-bold uppercase tracking-wider text-orange-800 dark:text-orange-300">
                        Have a Coupon?
                    </p>

                    @if (!empty($tableToken))
                        <div class="mb-3">
                            <label for="cart-coupon-phone" class="mb-1 block text-xs font-semibold text-stone-700 dark:text-stone-300">
                                Customer Phone Number
                            </label>
                            <input
                                id="cart-coupon-phone"
                                type="tel"
                                data-cart-coupon-phone
                                autocomplete="tel"
                                placeholder="Enter your registered phone number"
                                class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800 outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-white dark:placeholder:text-stone-500"
                            >
                        </div>
                    @endif

                    <div class="flex gap-2">
                        <input
                            id="cart-coupon-code"
                            type="text"
                            data-cart-coupon-code
                            autocomplete="off"
                            placeholder="Enter coupon code"
                            class="min-w-0 flex-1 rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm uppercase text-stone-800 outline-none transition placeholder:normal-case placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-white dark:placeholder:text-stone-500"
                        >
                        <button
                            type="button"
                            data-cart-coupon-apply
                            class="rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            Apply
                        </button>
                    </div>

                    <p data-cart-coupon-feedback class="mt-2 hidden text-xs font-medium" aria-live="polite"></p>

                    <div data-cart-available-coupons class="mt-3 hidden space-y-2">
                        <p class="text-xs font-bold text-stone-700 dark:text-stone-300">
                            Your Available Coupons
                        </p>
                        <div data-cart-available-coupons-list class="space-y-2"></div>
                    </div>
                </div>

                <div>
                    <label for="cart-order-notes" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                        Special Instructions (Optional)
                    </label>
                    <input
                        id="cart-order-notes"
                        type="text"
                        data-cart-notes
                        placeholder="Allergies, spice level, less oil, cutlery, gate code..."
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800 outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400"
                    >
                </div>
                </div>
            </div>

            {{-- Step 2: Payment (only when MMQR payment is needed) --}}
            <div class="hidden space-y-4" data-cart-step="2">
                <div class="rounded-2xl border border-stone-200/80 bg-stone-50/80 p-3.5 text-xs dark:border-stone-800 dark:bg-stone-800/60" data-cart-step2-summary>
                    <p class="font-semibold text-stone-800 dark:text-stone-100" data-cart-step2-summary-title>Order Summary</p>
                    <p class="mt-0.5 text-stone-500 dark:text-stone-400" data-cart-step2-summary-meta></p>
                </div>

                {{-- MMQR Scan Payment --}}
                <div class="rounded-2xl border border-orange-200 bg-orange-50/50 p-3.5 dark:border-orange-500/25 dark:bg-orange-500/10" data-cart-mmqr-section>
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-orange-800 dark:text-orange-300">MMQR Scan Payment</p>
                            <p class="text-[11px] text-stone-600 dark:text-stone-300">Scan to pay, then enter the last 6 digits and upload your payment slip.</p>
                        </div>
                        <span class="rounded-full bg-orange-100 px-2 py-0.5 text-[11px] font-bold text-orange-700 dark:bg-orange-500/20 dark:text-orange-300" data-cart-qr-amount>0 MMK</span>
                    </div>

                    @if ($paymentQrUrl)
                        <div class="mt-3 flex justify-center rounded-xl border border-stone-200 bg-white p-3 dark:border-stone-700">
                            <img
                                src="{{ $paymentQrUrl }}"
                                alt="Restaurant MMQR Payment Code"
                                class="max-h-52 w-auto rounded-lg object-contain"
                            >
                        </div>
                    @else
                        <p class="mt-2 rounded-lg border border-dashed border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                            Payment QR code is not configured yet. Please contact the restaurant.
                        </p>
                    @endif

                    <x-payment-wallet-box />

                    <div class="mt-3 space-y-2.5">
                        <div>
                            <label for="cart-payment-reference" class="mb-1 block text-xs font-semibold text-stone-700 dark:text-stone-300">
                                Transaction / Reference ID (Last 6 digits) <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="cart-payment-reference"
                                type="text"
                                inputmode="numeric"
                                minlength="6"
                                maxlength="6"
                                pattern="[0-9]{6}"
                                required
                                autocomplete="off"
                                data-cart-payment-reference
                                placeholder="Last 6 digits (e.g. 123456)"
                                class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800 outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400"
                            >
                            <p class="mt-1 text-[11px] text-stone-500 dark:text-stone-400">
                                Numbers only (last 6 digits).
                            </p>
                        </div>
                        <div>
                            <label for="cart-payment-proof" class="mb-1 block text-xs font-semibold text-stone-700 dark:text-stone-300">
                                Payment Screenshot / Slip <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="cart-payment-proof"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                required
                                data-cart-payment-proof
                                class="block w-full rounded-xl border border-stone-200 bg-white px-2.5 py-1.5 text-xs text-stone-700 file:mr-3 file:rounded-lg file:border-0 file:bg-orange-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-orange-700 hover:file:bg-orange-200 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-300 dark:file:bg-orange-500/20 dark:file:text-orange-300 dark:hover:file:bg-orange-500/30"
                            >
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="border-t border-stone-200 bg-stone-50/70 px-5 py-4 dark:border-stone-800 dark:bg-stone-950/70">
            <div class="flex items-center justify-between text-sm text-stone-600 dark:text-stone-400">
                <span>Total items</span>
                <span class="font-medium text-stone-900 dark:text-white" data-cart-total-qty>0</span>
            </div>
            <div class="mt-1 hidden items-center justify-between text-sm text-stone-600 dark:text-stone-400" data-cart-delivery-fee-row>
                <span>Delivery fee</span>
                <span class="font-medium text-stone-900 dark:text-white" data-cart-delivery-fee>0 MMK</span>
            </div>
            <div class="mt-1 hidden items-center justify-between text-sm text-emerald-600 dark:text-emerald-400" data-cart-discount-row>
                <span>Discount</span>
                <span class="font-semibold" data-cart-discount-amount>-0 MMK</span>
            </div>
            <div class="mt-1 hidden items-center justify-between text-sm text-stone-600 dark:text-stone-400" data-cart-tax-row>
                <span data-cart-tax-label>Tax</span>
                <span class="font-medium text-stone-900 dark:text-white" data-cart-tax-amount>0 MMK</span>
            </div>
            <div class="mt-1.5 flex items-center justify-between text-base font-bold text-stone-900 dark:text-white">
                <span>Total</span>
                <span class="text-orange-600 dark:text-orange-400" data-cart-total-price>0 MMK</span>
            </div>

            <div class="mt-4 flex items-center gap-2" data-cart-step1-actions>
                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-stone-100 disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:bg-stone-700"
                    data-cart-clear
                >
                    Clear
                </button>
                <button
                    type="button"
                    class="inline-flex flex-1 items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1"
                    data-cart-next
                    @disabled(!$storeIsOpen)
                >
                    {{ $storeIsOpen ? 'Continue to Payment →' : 'Currently Closed' }}
                </button>
            </div>

            <div class="mt-4 hidden items-center gap-2" data-cart-step2-actions>
                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-stone-100 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:bg-stone-700"
                    data-cart-prev
                >
                    &larr; Back
                </button>
                <button
                    type="button"
                    class="inline-flex flex-1 items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1"
                    data-cart-submit
                    @disabled(!$storeIsOpen)
                >
                    {{ $storeIsOpen ? 'Submit Order' : 'Currently Closed' }}
                </button>
            </div>
        </div>
    </aside>
</div>
