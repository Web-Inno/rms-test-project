<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt {{ $receipt->receipt_number }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style id="receipt-page-style"></style>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
            article { border: none !important; box-shadow: none !important; }
        }
        body.thermal-80 .receipt-shell { max-width: 80mm !important; }
        body.thermal-58 .receipt-shell { max-width: 58mm !important; }
        body.thermal-80 article,
        body.thermal-58 article {
            padding: 6px !important;
            font-size: 11px !important;
            border-radius: 0 !important;
        }
        body.thermal-58 article h1 { font-size: 14px !important; }
        body.thermal-58 article table,
        body.thermal-80 article table { font-size: 11px !important; }
    </style>
</head>
<body class="min-h-screen bg-stone-100 py-8 px-4 text-stone-900">
    <div class="receipt-shell mx-auto max-w-lg">
        <div class="no-print mb-4 flex flex-wrap items-center justify-between gap-2">
            <a href="{{ $backUrl }}" class="inline-flex items-center rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">
                &larr; Back
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="printReceipt('80mm')" class="inline-flex items-center rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs font-semibold text-stone-800 hover:bg-stone-50">
                    Thermal 80mm
                </button>
                <button type="button" onclick="printReceipt('58mm')" class="inline-flex items-center rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs font-semibold text-stone-800 hover:bg-stone-50">
                    Thermal 58mm
                </button>
                <button type="button" onclick="printReceipt('a4')" class="inline-flex items-center rounded-xl bg-orange-500 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-orange-600">
                    Print / Save PDF
                </button>
            </div>
        </div>

@php
    $siteName = \App\Models\Setting::siteName();
    $siteLogoUrl = \App\Models\Setting::siteLogoUrl();
@endphp
        <article class="relative overflow-hidden rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
            {{-- Dynamic Restaurant Watermark (auto-updates from General & Site Identity settings) --}}
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 flex flex-col items-center justify-center gap-2 select-none opacity-[0.06]">
                @if ($siteLogoUrl)
                    <img src="{{ $siteLogoUrl }}" alt="" class="max-h-36 w-auto object-contain grayscale">
                @endif
                <span class="-rotate-12 text-center text-3xl font-black uppercase tracking-widest text-stone-900">
                    {{ $siteName }}
                </span>
            </div>

            <div class="relative z-10">
            <header class="border-b border-dashed border-stone-300 pb-4 text-center">
                @if ($siteLogoUrl)
                    <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="mx-auto mb-2 h-10 w-auto rounded-lg object-contain">
                @endif
                <p class="text-xs font-bold uppercase tracking-widest text-orange-600">Payment Receipt</p>
                <h1 class="mt-1 text-xl font-extrabold text-stone-900">{{ $siteName }}</h1>
                <p class="mt-1 font-mono text-sm font-semibold text-stone-700">{{ $receipt->receipt_number }}</p>
                <p class="mt-0.5 text-xs text-stone-500">Issued {{ $receipt->issued_at?->format('M j, Y g:i A') }}</p>
            </header>

            <dl class="mt-4 grid grid-cols-2 gap-y-2 text-xs text-stone-600">
                <div>
                    <dt class="font-semibold uppercase tracking-wide text-stone-400">Order</dt>
                    <dd class="mt-0.5 font-mono font-semibold text-stone-900">{{ $receipt->order_number }}</dd>
                </div>
                <div>
                    <dt class="font-semibold uppercase tracking-wide text-stone-400">Order Type</dt>
                    <dd class="mt-0.5 font-medium text-stone-900">
                        {{ ucfirst(str_replace('_', ' ', (string) $order->order_type)) }}
                        @if ($order->table?->name)
                            · Table {{ $order->table->name }}
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="font-semibold uppercase tracking-wide text-stone-400">Payment Method</dt>
                    <dd class="mt-0.5 font-semibold text-stone-900">
                        {{ $receipt->payment_method === 'cash' ? 'Cash' : 'MMQR Mobile Payment' }}
                        @if ($receipt->collection_point)
                            ({{ ucfirst($receipt->collection_point) }})
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="font-semibold uppercase tracking-wide text-stone-400">
                        {{ $receipt->payment_method === 'cash' ? 'Collected By' : 'Verified By' }}
                    </dt>
                    <dd class="mt-0.5 font-medium text-stone-900">{{ $receipt->issuer?->name ?? 'Staff' }}</dd>
                </div>
                @if ($receipt->payment_reference)
                    <div class="col-span-2">
                        <dt class="font-semibold uppercase tracking-wide text-stone-400">Transaction Reference</dt>
                        <dd class="mt-0.5 font-mono font-medium text-stone-900">{{ $receipt->payment_reference }}</dd>
                    </div>
                @endif
            </dl>

            <div class="mt-5 border-t border-dashed border-stone-300 pt-4">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 text-xs uppercase text-stone-400">
                            <th class="pb-2 font-semibold">Item</th>
                            <th class="pb-2 text-center font-semibold">Qty</th>
                            <th class="pb-2 text-right font-semibold">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach (($receipt->items_snapshot ?? []) as $item)
                            <tr>
                                <td class="py-2 pr-2">
                                    <p class="font-medium text-stone-900">{{ $item['name'] ?? 'Item' }}</p>
                                    @if (! empty($item['notes']))
                                        <p class="text-xs text-stone-500">{{ $item['notes'] }}</p>
                                    @endif
                                </td>
                                <td class="py-2 text-center text-stone-700">{{ $item['quantity'] ?? 1 }}</td>
                                <td class="py-2 text-right font-medium text-stone-900">{{ number_format((float) ($item['line_total'] ?? 0), 0) }} MMK</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 space-y-1.5 border-t border-dashed border-stone-300 pt-4 text-sm">
                <div class="flex justify-between text-stone-600">
                    <span>Items Subtotal</span>
                    <span>{{ number_format((float) $receipt->items_subtotal, 0) }} MMK</span>
                </div>
                @if ((float) $receipt->discount_amount > 0)
                    <div class="flex justify-between text-emerald-700">
                        <span>Coupon Discount</span>
                        <span>-{{ number_format((float) $receipt->discount_amount, 0) }} MMK</span>
                    </div>
                @endif
                @if ((float) $receipt->delivery_fee > 0)
                    <div class="flex justify-between text-stone-600">
                        <span>Delivery Fee</span>
                        <span>{{ number_format((float) $receipt->delivery_fee, 0) }} MMK</span>
                    </div>
                @endif
                @if ((float) $receipt->tax_amount > 0 || (float) $receipt->tax_rate > 0)
                    <div class="flex justify-between text-stone-600">
                        <span>Tax ({{ number_format((float) $receipt->tax_rate, 2) }}%)</span>
                        <span>{{ number_format((float) $receipt->tax_amount, 0) }} MMK</span>
                    </div>
                @endif
                <div class="flex justify-between border-t border-stone-200 pt-2 text-base font-bold text-stone-900">
                    <span>Total Paid</span>
                    <span class="text-orange-600">{{ number_format((float) $receipt->total_paid, 0) }} MMK</span>
                </div>
            </div>

            <footer class="mt-6 border-t border-stone-100 pt-3 text-center text-xs text-stone-400">
                Thank you for dining with us!
            </footer>
            </div>
        </article>
    </div>

    <script>
        function printReceipt(mode) {
            const pageStyle = document.getElementById('receipt-page-style');
            document.body.classList.remove('thermal-80', 'thermal-58');

            if (mode === '80mm') {
                document.body.classList.add('thermal-80');
                if (pageStyle) pageStyle.textContent = '@page { size: 80mm auto; margin: 2mm; }';
            } else if (mode === '58mm') {
                document.body.classList.add('thermal-58');
                if (pageStyle) pageStyle.textContent = '@page { size: 58mm auto; margin: 2mm; }';
            } else if (pageStyle) {
                pageStyle.textContent = '@page { size: auto; margin: 12mm; }';
            }

            window.print();
        }

        window.addEventListener('afterprint', () => {
            document.body.classList.remove('thermal-80', 'thermal-58');
            const pageStyle = document.getElementById('receipt-page-style');
            if (pageStyle) pageStyle.textContent = '';
        });
    </script>
</body>
</html>
