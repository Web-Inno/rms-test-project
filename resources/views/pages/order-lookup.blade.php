<x-menu-layout>
    <main class="mx-auto max-w-2xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-600 hover:text-orange-600 dark:text-stone-400 dark:hover:text-orange-400">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back to Menu
                </a>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-stone-900 dark:text-white sm:text-3xl">Track Your Order</h1>
                <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">Enter your order number (and phone number for delivery or pickup orders).</p>
            </div>
            <a href="{{ route('orders.history') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-700 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300">
                Recent Order History
            </a>
        </div>

        <form method="GET" action="{{ route('orders.lookup') }}" class="client-glass-card p-6 space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="lookup-order-number" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500">
                        Order Number <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="lookup-order-number"
                        name="order_number"
                        type="text"
                        value="{{ $orderNumber }}"
                        placeholder="e.g. ORD-AB12CD34EF"
                        required
                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20"
                    >
                </div>

                <div>
                    <label for="lookup-phone" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500">
                        Phone Number
                    </label>
                    <input
                        id="lookup-phone"
                        name="phone"
                        type="tel"
                        value="{{ $phone }}"
                        placeholder="e.g. 09123456789"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20"
                    >
                </div>
            </div>

            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600">
                Check Order Status
            </button>
        </form>

        @if ($lookupError)
            <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700">
                {{ $lookupError }}
            </div>
        @endif

        @if ($order)
            <section class="client-glass-card mt-6 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-200 pb-4 dark:border-stone-800">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Order</p>
                        <h2 class="text-lg font-bold text-stone-900 dark:text-white">{{ $order->order_number }}</h2>
                        <p class="mt-0.5 text-xs text-stone-500">
                            {{ ucfirst(str_replace('_', ' ', $order->order_type ?? 'dine_in')) }}
                            @if ($order->table)
                                · Table {{ $order->table->name }}
                            @endif
                            · Placed {{ $order->created_at?->format('M j, Y H:i') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $order->payment_status === 'verified' ? 'bg-emerald-50 text-emerald-700' : ($order->payment_status === 'rejected_refunded' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700') }}">
                            Payment: {{ $order->payment_status === 'verified' ? 'Verified' : ($order->payment_status === 'rejected_refunded' ? 'Rejected & Refunded' : 'Pending Review') }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $order->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($order->status === 'out_for_delivery' ? 'bg-purple-100 text-purple-800' : ($order->status === 'in_progress' ? 'bg-blue-100 text-blue-800' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800'))) }}">
                            {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                        </span>
                    </div>
                </div>

                @if ($order->rejection_reason)
                    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs text-red-700 dark:border-red-500/30 dark:bg-red-950/40 dark:text-red-300">
                        <span class="font-semibold">Notice:</span> {{ $order->rejection_reason }}
                    </div>
                @endif

                <ul class="mt-4 divide-y divide-stone-200/70 text-sm text-stone-800 dark:divide-stone-700/70 dark:text-stone-100">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-3 py-2.5">
                            <span class="font-medium text-stone-800 dark:text-stone-100">
                                {{ $item->quantity }} × {{ $item->menu?->name ?? 'Menu item' }}
                                <span class="ml-1 text-xs font-normal text-stone-500 dark:text-stone-300">({{ number_format((float) $item->unit_price, 0) }} MMK each)</span>
                            </span>
                            <span class="font-semibold text-stone-900 dark:text-white">{{ number_format((float) $item->unit_price * $item->quantity, 0) }} MMK</span>
                        </li>
                    @endforeach
                </ul>

                @php
                    $lookupItemsSubtotal = (float) ($order->items_subtotal ?? 0) > 0
                        ? (float) $order->items_subtotal
                        : (float) $order->items->sum(fn ($item) => (float) $item->unit_price * (int) $item->quantity);
                @endphp

                <div class="mt-4 space-y-1.5 border-t border-stone-200 pt-3 text-sm dark:border-stone-700/70">
                    <div class="flex justify-between text-stone-600 dark:text-stone-200">
                        <span>Subtotal</span>
                        <span class="font-medium">{{ number_format($lookupItemsSubtotal, 0) }} MMK</span>
                    </div>
                    @if ((float) $order->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700 dark:text-emerald-400">
                            <span>Discount</span>
                            <span>-{{ number_format((float) $order->discount_amount, 0) }} MMK</span>
                        </div>
                    @endif
                    @if ((float) $order->delivery_fee > 0)
                        <div class="flex justify-between text-stone-600 dark:text-stone-200">
                            <span>Delivery fee</span>
                            <span>{{ number_format((float) $order->delivery_fee, 0) }} MMK</span>
                        </div>
                    @endif
                    @if ((float) ($order->tax_amount ?? 0) > 0)
                        <div class="flex justify-between text-stone-600 dark:text-stone-200">
                            <span>Tax ({{ number_format((float) $order->tax_rate, 2) }}%)</span>
                            <span>{{ number_format((float) $order->tax_amount, 0) }} MMK</span>
                        </div>
                    @endif
                    <div class="flex justify-between pt-1 text-base font-bold text-stone-900 dark:text-white">
                        <span>Total</span>
                        <span class="text-orange-600 dark:text-orange-400">{{ number_format((float) $order->subtotal, 0) }} MMK</span>
                    </div>
                </div>

                @if ($order->receipt)
                    <div class="mt-4 flex items-center justify-end border-t border-stone-100 pt-3">
                        <a
                            href="{{ route('orders.receipt', array_filter(['order' => $order->order_number, 'phone' => $phone])) }}"
                            class="inline-flex items-center rounded-xl bg-stone-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-stone-800"
                        >
                            View / Print Receipt ({{ $order->receipt->receipt_number }})
                        </a>
                    </div>
                @endif
            </section>
        @endif
        @if ($order)
            <script>
                (() => {
                    const refresh = () => window.location.reload();
                    if (window.Echo) {
                        window.Echo.channel(@json('order.'.$order->order_number)).listen('.order.updated', refresh);
                        window.Echo.connector?.pusher?.connection?.bind('connected', refresh);
                    }
                })();
            </script>
        @endif
        <script>
            (() => {
                try {
                    const recent = JSON.parse(window.localStorage.getItem('restomenu_recent_orders') || '[]');
                    if (!Array.isArray(recent) || recent.length === 0) return;

                    const orderInput = document.getElementById('lookup-order-number');
                    const phoneInput = document.getElementById('lookup-phone');
                    const currentOrder = (orderInput?.value || '').trim().toUpperCase();
                    const matched = currentOrder
                        ? recent.find((o) => o && String(o.order_number || '').toUpperCase() === currentOrder)
                        : recent[0];

                    if (!matched) return;

                    if (orderInput && !orderInput.value && matched.order_number) {
                        orderInput.value = String(matched.order_number);
                    }
                    if (phoneInput && !phoneInput.value && matched.customer_phone) {
                        phoneInput.value = String(matched.customer_phone);
                    }
                } catch {}
            })();
        </script>
    </main>
</x-menu-layout>
