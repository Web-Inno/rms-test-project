<x-menu-layout :title="'Recent Orders · ' . \App\Models\Setting::siteName()">
    <main class="mx-auto w-full max-w-2xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('home') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-700 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300">
                &larr; Back to Menu
            </a>
            <a href="{{ route('orders.lookup') }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-orange-500 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-orange-600">
                Track Order
            </a>
        </div>

        <section class="client-glass-card p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-stone-900 dark:text-white">Recent Order History</h1>
                    <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                        Orders placed from this device (delivery &amp; counter pickup).
                    </p>
                </div>
                <button type="button" id="clear-recent-orders"
                    class="hidden rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-600 transition hover:border-rose-300 hover:text-rose-600 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-300 dark:hover:border-rose-500/40 dark:hover:text-rose-300">
                    Clear History
                </button>
            </div>

            <ul id="recent-orders-list" class="divide-y divide-stone-200/70 dark:divide-stone-700/70"></ul>

            <div id="recent-orders-empty" class="hidden rounded-xl border border-dashed border-stone-300 p-6 text-center text-sm text-stone-500 dark:border-stone-700 dark:text-stone-400">
                No recent orders saved on this device yet.
                <div class="mt-3">
                    <a href="{{ route('orders.lookup') }}" class="inline-flex items-center rounded-xl bg-orange-500 px-4 py-2 text-xs font-semibold text-white transition hover:bg-orange-600">
                        Track an Order
                    </a>
                </div>
            </div>
        </section>

        <script>
            (function () {
                const KEY = 'restomenu_recent_orders';
                const list = document.getElementById('recent-orders-list');
                const empty = document.getElementById('recent-orders-empty');
                const clearBtn = document.getElementById('clear-recent-orders');
                const lookupBase = @json(route('orders.lookup'));
                if (!list || !empty) return;

                function load() {
                    try {
                        const parsed = JSON.parse(window.localStorage.getItem(KEY) || '[]');
                        return Array.isArray(parsed) ? parsed.filter((o) => o && o.order_number) : [];
                    } catch {
                        return [];
                    }
                }

                function render() {
                    const items = load();
                    const hasItems = items.length > 0;
                    list.classList.toggle('hidden', !hasItems);
                    empty.classList.toggle('hidden', hasItems);
                    clearBtn?.classList.toggle('hidden', !hasItems);

                    list.innerHTML = items.map((item) => {
                        const typeLabel = item.order_type ? String(item.order_type).replace(/_/g, ' ') : '';
                        const params = new URLSearchParams({ order_number: String(item.order_number) });
                        if (item.customer_phone) params.set('phone', String(item.customer_phone));
                        const url = `${lookupBase}?${params.toString()}`;
                        return `
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-stone-900 dark:text-white">${String(item.order_number)}</p>
                                    <p class="text-xs text-stone-500 dark:text-stone-400">${typeLabel}${item.placed_at ? (typeLabel ? ' · ' + String(item.placed_at) : '') : ''}</p>
                                </div>
                                <a href="${url}" class="inline-flex items-center rounded-xl bg-orange-500 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-orange-600">
                                    Track Order
                                </a>
                            </li>
                        `;
                    }).join('');
                }

                clearBtn?.addEventListener('click', () => {
                    try { window.localStorage.removeItem(KEY); } catch {}
                    render();
                });

                render();
            })();
        </script>
    </main>
</x-menu-layout>
