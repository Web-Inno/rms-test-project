@props([
    'tableName' => null,
    'tableToken' => null,
])

@php
    $paymentQrUrl = \App\Models\Setting::paymentQrUrl();
    $storeIsOpen = \App\Models\Setting::isStoreOpen();
    $deliveryFee = \App\Models\Setting::deliveryFee();
    $minDeliveryOrder = \App\Models\Setting::minDeliveryOrder();
@endphp

{{-- Slide-Over Cart Drawer (from right, all screen sizes) --}}
<div id="cart-drawer" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-label="Your order cart"
    aria-hidden="true">
    <div id="cart-drawer-backdrop"
        class="fixed inset-0 transition-opacity duration-300 opacity-0 bg-stone-900/50 backdrop-blur-sm"
        data-cart-backdrop></div>

    <aside id="cart-drawer-panel"
        class="fixed inset-y-0 right-0 z-10 flex flex-col w-full h-full max-w-md transition-transform duration-300 ease-out translate-x-full border-l shadow-2xl border-orange-200/60 bg-white/85 backdrop-blur-2xl dark:border-orange-500/20 dark:bg-stone-900/85 dark:text-stone-100"
        data-cart-container="drawer" data-store-open="{{ $storeIsOpen ? '1' : '0' }}"
        data-delivery-fee="{{ number_format($deliveryFee, 2, '.', '') }}"
        data-min-delivery-order="{{ number_format($minDeliveryOrder, 2, '.', '') }}">
        <div class="flex items-center justify-between px-5 py-4 border-b border-stone-200 dark:border-stone-800">
            <div>
                <h2 class="text-base font-bold text-stone-900 dark:text-white">Your Order</h2>
                @if ($tableName)
                    <p class="text-xs font-medium text-orange-600 dark:text-orange-400">Table {{ $tableName }} ·
                        Dine-In</p>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <span
                    class="inline-flex items-center rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300"
                    data-cart-count-badge>
                    0 items
                </span>
                <button type="button"
                    class="rounded-lg p-1.5 text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100"
                    data-cart-close aria-label="Close cart">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        @unless ($storeIsOpen)
            <div
                class="px-4 py-3 mx-5 mt-4 text-xs font-semibold border rounded-xl border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                The restaurant is currently closed for new online orders. Please check back during operating hours.
            </div>
        @endunless

        <div class="hidden px-4 py-3 mx-5 mt-4 text-sm font-medium border rounded-xl" data-cart-feedback role="status"
            aria-live="polite"></div>

        <div class="hidden p-4 mx-5 mt-4 border rounded-2xl border-stone-200 bg-stone-50 dark:border-stone-700/80 dark:bg-stone-800/70"
            data-order-tracker aria-live="polite">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold tracking-wider uppercase text-stone-500 dark:text-stone-400">Live
                        Order Status</p>
                    <p class="mt-0.5 text-sm font-bold text-stone-900 dark:text-white" data-order-number></p>
                </div>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                    data-order-status-badge></span>
            </div>
            <p class="mt-2 text-xs text-stone-600 dark:text-stone-300" data-order-status-message></p>
            <div class="flex items-center justify-between gap-2 mt-3">
                <a href="{{ route('orders.lookup') }}"
                    class="text-xs font-semibold text-orange-600 hover:underline dark:text-orange-400">
                    Order Lookup
                </a>
                <div class="flex items-center gap-2">
                    <button type="button"
                        class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:bg-stone-700"
                        data-order-refresh>
                        Refresh
                    </button>
                    <button type="button"
                        class="rounded-lg px-2.5 py-1 text-xs font-medium text-stone-500 hover:bg-stone-200/60 hover:text-stone-800 dark:text-stone-400 dark:hover:bg-stone-700/60 dark:hover:text-stone-200"
                        data-order-dismiss>
                        Dismiss
                    </button>
                </div>
            </div>
        </div>

        <div class="flex-1 px-5 py-4 overflow-y-auto">
            <div data-cart-items></div>

            <div class="pt-4 mt-5 space-y-4 border-t border-stone-200 dark:border-stone-800" data-checkout-fields>
                @if (empty($tableToken))
                    <div>
                        <label for="cart-order-type"
                            class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                            Order Type
                        </label>
                        <select id="cart-order-type" data-cart-order-type
                            class="w-full px-3 py-2 text-sm font-medium transition bg-white border outline-none rounded-xl border-stone-200 text-stone-800 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:focus:border-orange-400">
                            <option value="delivery" selected>Home Delivery</option>
                            <option value="pickup">Counter Pickup</option>
                        </select>
                        @if ($minDeliveryOrder > 0)
                            <p class="mt-1 text-[11px] text-stone-500 dark:text-stone-400" data-cart-min-delivery-hint>
                                Minimum order for delivery: ${{ number_format($minDeliveryOrder, 2) }}
                            </p>
                        @endif
                    </div>

                    <div class="space-y-3" data-cart-customer-fields>
                        <div>
                            <label for="cart-customer-name"
                                class="block mb-1 text-xs font-semibold tracking-wide uppercase text-stone-500 dark:text-stone-400">
                                Your Name <span class="text-red-500">*</span>
                            </label>
                            <input id="cart-customer-name" type="text" data-cart-customer-name
                                placeholder="e.g. Aung Aung"
                                class="w-full px-3 py-2 text-sm transition bg-white border outline-none rounded-xl border-stone-200 text-stone-800 placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400">
                        </div>
                        <div>
                            <label for="cart-customer-phone"
                                class="block mb-1 text-xs font-semibold tracking-wide uppercase text-stone-500 dark:text-stone-400">
                                Phone Number <span class="text-red-500">*</span>
                            </label>
                            <input id="cart-customer-phone" type="tel" data-cart-customer-phone
                                placeholder="e.g. 09-XXXXXXXXX"
                                class="w-full px-3 py-2 text-sm transition bg-white border outline-none rounded-xl border-stone-200 text-stone-800 placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400">
                        </div>
                        <div data-cart-address-wrapper>
                            <label for="cart-delivery-address"
                                class="block mb-1 text-xs font-semibold tracking-wide uppercase text-stone-500 dark:text-stone-400">
                                Delivery Address <span class="text-red-500">*</span>
                            </label>
                            <textarea id="cart-delivery-address" rows="2" data-cart-delivery-address
                                placeholder="Street, township, building / landmark..."
                                class="w-full px-3 py-2 text-sm transition bg-white border outline-none rounded-xl border-stone-200 text-stone-800 placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400"></textarea>
                        </div>
                    </div>
                @else
                    <div>
                        <label for="cart-payment-method"
                            class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                            Payment Method
                        </label>
                        <select id="cart-payment-method" data-cart-payment-method
                            class="w-full px-3 py-2 text-sm font-medium transition bg-white border outline-none rounded-xl border-stone-200 text-stone-800 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:focus:border-orange-400">
                            <option value="mmqr" selected>MMQR Scan Payment</option>
                            <option value="cash">Pay at Counter / Cash</option>
                        </select>
                    </div>
                @endif

                <div>
                    <label for="cart-order-notes"
                        class="block mb-1 text-xs font-semibold tracking-wide uppercase text-stone-500 dark:text-stone-400">
                        Order Notes (Optional)
                    </label>
                    <input id="cart-order-notes" type="text" data-cart-notes
                        placeholder="No spicy, extra sauce, gate code..."
                        class="w-full px-3 py-2 text-sm transition bg-white border outline-none rounded-xl border-stone-200 text-stone-800 placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400">
                </div>

                {{-- Coupon Section --}}
                <div
                    class="rounded-2xl border border-orange-200 bg-orange-50/50 p-3.5 dark:border-orange-500/25 dark:bg-orange-500/10">
                    <p class="mb-2 text-xs font-bold tracking-wider text-orange-800 uppercase dark:text-orange-300">
                        Have a Coupon?
                    </p>

                    @if (!empty($tableToken))
                        <div class="mb-3">
                            <label class="block mb-1 text-xs font-semibold text-stone-700 dark:text-stone-300">
                                Customer Phone Number
                            </label>

                            <input type="tel" data-cart-coupon-phone
                                placeholder="Enter your registered phone number"
                                class="w-full px-3 py-2 text-sm bg-white border rounded-xl border-stone-200 dark:border-stone-700 dark:bg-stone-800 dark:text-white">
                        </div>
                    @endif

                    <div class="flex gap-2">
                        <input id="cart-coupon-code" type="text" data-cart-coupon-code
                            placeholder="Enter coupon code"
                            class="flex-1 min-w-0 px-3 py-2 text-sm uppercase bg-white border rounded-xl border-stone-200 dark:border-stone-700 dark:bg-stone-800 dark:text-white">

                        <button type="button" data-cart-coupon-apply
                            class="px-4 py-2 text-sm font-semibold text-white bg-orange-500 rounded-xl hover:bg-orange-600">
                            Apply
                        </button>
                    </div>

                    <p data-cart-coupon-feedback class="hidden mt-2 text-xs font-medium" aria-live="polite"></p>
                    {{-- Available Customer Coupons --}}
                    <div data-cart-available-coupons class="hidden mt-3 space-y-2">
                        <p class="text-xs font-bold text-stone-700 dark:text-stone-300">
                            Your Available Coupons
                        </p>

                        <div data-cart-available-coupons-list class="space-y-2"></div>
                    </div>
                </div>

                {{-- MMQR Scan Payment --}}
                <div class="rounded-2xl border border-orange-200 bg-orange-50/50 p-3.5 dark:border-orange-500/25 dark:bg-orange-500/10"
                    data-cart-mmqr-section>
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold tracking-wider text-orange-800 uppercase dark:text-orange-300">
                                MMQR Scan Payment</p>
                            <p class="text-[11px] text-stone-600 dark:text-stone-300">Scan to pay, then upload slip or
                                enter transaction ID.</p>
                        </div>
                        <span
                            class="rounded-full bg-orange-100 px-2 py-0.5 text-[11px] font-bold text-orange-700 dark:bg-orange-500/20 dark:text-orange-300"
                            data-cart-qr-amount>$0.00</span>
                    </div>

                    @if ($paymentQrUrl)
                        <div
                            class="flex justify-center p-3 mt-3 bg-white border rounded-xl border-stone-200 dark:border-stone-700">
                            <img src="{{ $paymentQrUrl }}" alt="Restaurant MMQR Payment Code"
                                class="object-contain w-auto rounded-lg max-h-52">
                        </div>
                    @else
                        <p
                            class="px-3 py-2 mt-2 text-xs border border-dashed rounded-lg border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                            Payment QR code is not configured yet. Please contact the restaurant.
                        </p>
                    @endif

                    <div class="mt-3 space-y-2.5">
                        <div>
                            <label for="cart-payment-reference"
                                class="block mb-1 text-xs font-semibold text-stone-700 dark:text-stone-300">
                                Transaction / Reference ID
                            </label>
                            <input id="cart-payment-reference" type="text" data-cart-payment-reference
                                placeholder="Last 6 digits or full transaction ID"
                                class="w-full px-3 py-2 text-sm transition bg-white border outline-none rounded-xl border-stone-200 text-stone-800 placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400">
                        </div>
                        <div>
                            <label for="cart-payment-proof"
                                class="block mb-1 text-xs font-semibold text-stone-700 dark:text-stone-300">
                                Payment Screenshot / Slip
                            </label>
                            <input id="cart-payment-proof" type="file" accept="image/png,image/jpeg,image/webp"
                                data-cart-payment-proof
                                class="block w-full rounded-xl border border-stone-200 bg-white px-2.5 py-1.5 text-xs text-stone-700 file:mr-3 file:rounded-lg file:border-0 file:bg-orange-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-orange-700 hover:file:bg-orange-200 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-300 dark:file:bg-orange-500/20 dark:file:text-orange-300 dark:hover:file:bg-orange-500/30">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="px-5 py-4 border-t border-stone-200 bg-stone-50/70 dark:border-stone-800 dark:bg-stone-950/70">
            <div class="flex items-center justify-between text-sm text-stone-600 dark:text-stone-400">
                <span>Total items</span>
                <span class="font-medium text-stone-900 dark:text-white" data-cart-total-qty>0</span>
            </div>
            <div class="items-center justify-between hidden mt-1 text-sm text-stone-600 dark:text-stone-400"
                data-cart-delivery-fee-row>
                <span>Delivery fee</span>
                <span class="font-medium text-stone-900 dark:text-white" data-cart-delivery-fee>$0.00</span>
            </div>
            <div class="items-center justify-between hidden mt-1 text-sm text-emerald-600 dark:text-emerald-400"
                data-cart-discount-row>
                <span>Discount</span>
                <span class="font-semibold" data-cart-discount-amount>-$0.00</span>
            </div>
            <div class="mt-1.5 flex items-center justify-between text-base font-bold text-stone-900 dark:text-white">
                <span>Total</span>
                <span class="text-orange-600 dark:text-orange-400" data-cart-total-price>$0.00</span>
            </div>

            <div class="flex items-center gap-2 mt-4">
                <button type="button"
                    class="inline-flex items-center justify-center rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-stone-100 disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:bg-stone-700"
                    data-cart-clear>
                    Clear
                </button>
                <button type="button"
                    class="inline-flex flex-1 items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1"
                    data-cart-submit @disabled(!$storeIsOpen)>
                    {{ $storeIsOpen ? 'Submit Order' : 'Currently Closed' }}
                </button>
            </div>
        </div>
    </aside>
</div>
