@extends('admin.layouts.app')

@section('title', 'Invoice ' . $invoice->invoice_number)
@section('page-title', 'Invoice ' . $invoice->invoice_number)
@section('page-subtitle', 'Consolidated dining-session invoice and partial payment tracking')

@section('content')
    <div class="space-y-6">
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50/90 p-3 text-sm text-rose-700 dark:border-rose-500/40 dark:bg-rose-900/30 dark:text-rose-200">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <style id="invoice-page-style"></style>
        <style>
            @media print {
                #admin-sidebar, header, .no-print { display: none !important; }
                body, main { background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
                #invoice-printable-card { border: none !important; box-shadow: none !important; background: #ffffff !important; color: #111827 !important; }
            }
            body.thermal-80 #invoice-printable-card { max-width: 80mm !important; padding: 6px !important; font-size: 11px !important; border-radius: 0 !important; }
            body.thermal-58 #invoice-printable-card { max-width: 58mm !important; padding: 6px !important; font-size: 11px !important; border-radius: 0 !important; }
            body.thermal-80 #invoice-printable-card table,
            body.thermal-58 #invoice-printable-card table { font-size: 11px !important; }
        </style>

        <div class="no-print flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('admin.invoices') }}" class="admin-btn-neutral px-3.5 py-2 text-xs">&larr; All Invoices</a>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="printInvoice('80mm')" class="admin-btn-neutral px-3 py-2 text-xs">Thermal 80mm</button>
                <button type="button" onclick="printInvoice('58mm')" class="admin-btn-neutral px-3 py-2 text-xs">Thermal 58mm</button>
                <button type="button" onclick="printInvoice('a4')" class="admin-btn-primary px-4 py-2 text-xs">Print / Save PDF</button>
            </div>
        </div>

        @php
            $siteName = \App\Models\Setting::siteName();
            $siteLogoUrl = \App\Models\Setting::siteLogoUrl();
        @endphp
        <section id="invoice-printable-card" class="admin-glass-card relative overflow-hidden p-6 space-y-4">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 flex flex-col items-center justify-center gap-2 select-none opacity-[0.06]">
                @if ($siteLogoUrl)
                    <img src="{{ $siteLogoUrl }}" alt="" class="max-h-36 w-auto object-contain grayscale">
                @endif
                <span class="-rotate-12 text-center text-3xl font-black uppercase tracking-widest text-stone-900 dark:text-white">
                    {{ $siteName }}
                </span>
            </div>
            <div class="relative z-10 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-200 pb-4 dark:border-stone-800">
                <div class="flex items-center gap-3">
                    @if ($siteLogoUrl)
                        <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="h-10 w-auto rounded-lg object-contain">
                    @endif
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-orange-600">{{ $siteName }}</p>
                        <p class="font-mono text-lg font-bold text-slate-900 dark:text-white">{{ $invoice->invoice_number }}</p>
                        <p class="text-xs text-slate-500">
                            Session #{{ $invoice->table_session_id }} · Table {{ $invoice->session?->table?->name ?? '-' }} · Issued {{ $invoice->issued_at?->format('M j, Y g:i A') }}
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-orange-500/15 px-3 py-1 text-xs font-bold uppercase text-orange-600">
                    {{ $invoice->status }}
                </span>
            </div>

            <table class="w-full text-left text-sm">
                <thead class="admin-table-head">
                    <tr>
                        <th class="py-2">Item</th>
                        <th class="py-2 text-center">Qty</th>
                        <th class="py-2 text-right">Unit Price</th>
                        <th class="py-2 text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 dark:divide-stone-800">
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td class="py-2">{{ $item->item_name }}</td>
                            <td class="py-2 text-center">{{ $item->quantity }}</td>
                            <td class="py-2 text-right">{{ number_format((float) $item->unit_price, 0) }} MMK</td>
                            <td class="py-2 text-right font-semibold">{{ number_format((float) $item->line_total, 0) }} MMK</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="space-y-1 border-t border-stone-200 pt-3 text-sm dark:border-stone-800">
                <div class="flex justify-between text-slate-600 dark:text-slate-300"><span>Items Subtotal</span><span>{{ number_format((float) $invoice->items_subtotal, 0) }} MMK</span></div>
                @if ((float) $invoice->discount_amount > 0)
                    <div class="flex justify-between text-emerald-600"><span>Discounts</span><span>-{{ number_format((float) $invoice->discount_amount, 0) }} MMK</span></div>
                @endif
                @if ((float) $invoice->tax_amount > 0)
                    <div class="flex justify-between text-slate-600 dark:text-slate-300"><span>Tax</span><span>{{ number_format((float) $invoice->tax_amount, 0) }} MMK</span></div>
                @endif
                <div class="flex justify-between font-bold text-slate-900 dark:text-white"><span>Total Amount</span><span>{{ number_format((float) $invoice->total_amount, 0) }} MMK</span></div>
                <div class="flex justify-between text-emerald-600 font-semibold"><span>Verified Paid</span><span>{{ number_format((float) $invoice->amount_paid, 0) }} MMK</span></div>
                <div class="flex justify-between text-orange-600 font-bold text-base"><span>Balance Due</span><span>{{ number_format((float) $invoice->balance_due, 0) }} MMK</span></div>
            </div>
            </div>
        </section>

        @if ((float) $invoice->balance_due > 0 && $invoice->status !== 'void')
            <section class="no-print admin-glass-card p-5">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Record Partial or Full Payment</h2>
                <form method="POST" action="{{ route('admin.invoices.payments.store', $invoice) }}" class="mt-4 grid gap-3 sm:grid-cols-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Method</label>
                        <select name="payment_method" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm dark:border-stone-700 dark:bg-stone-800">
                            <option value="cash">Cash (Instant Verify)</option>
                            <option value="mmqr">MMQR (Pending Verify)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Amount (MMK)</label>
                        <input type="number" step="0.01" min="0.01" max="{{ $invoice->balance_due }}" name="amount" value="{{ $invoice->balance_due }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm dark:border-stone-700 dark:bg-stone-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Reference (MMQR)</label>
                        <input type="text" name="payment_reference" placeholder="Optional" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm dark:border-stone-700 dark:bg-stone-800">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="admin-btn-primary w-full justify-center py-2 text-xs">Record Payment</button>
                    </div>
                </form>
            </section>
        @endif

        <section class="no-print admin-glass-card p-5">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Payments</h2>
            <div class="mt-3 divide-y divide-stone-200/70 text-xs dark:divide-stone-800">
                @forelse ($invoice->payments as $payment)
                    <div class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                        <div>
                            <span class="font-mono font-semibold">{{ $payment->payment_number }}</span>
                            <span class="ml-2">{{ strtoupper($payment->payment_method) }} · {{ number_format((float) $payment->amount, 0) }} MMK · <strong class="uppercase">{{ $payment->status }}</strong></span>
                            @if ($payment->payment_reference)
                                <span class="ml-2 font-mono text-slate-500">Ref: {{ $payment->payment_reference }}</span>
                            @endif
                        </div>
                        @if ($payment->status === 'pending')
                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('admin.invoices.payments.verify', $payment) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="accept">
                                    <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-white">Verify</button>
                                </form>
                                <form method="POST" action="{{ route('admin.invoices.payments.verify', $payment) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="rounded-lg bg-rose-600 px-2.5 py-1 text-white">Reject</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="py-3 text-slate-500">No payments recorded yet.</p>
                @endforelse
            </div>
        </section>
    </div>

    <script>
        function printInvoice(mode) {
            const pageStyle = document.getElementById('invoice-page-style');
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
            const pageStyle = document.getElementById('invoice-page-style');
            if (pageStyle) pageStyle.textContent = '';
        });
    </script>
@endsection
