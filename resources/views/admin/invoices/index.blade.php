@extends('admin.layouts.app')

@section('title', 'Session Invoices | Admin Panel')
@section('page-title', 'Session Invoices')
@section('page-subtitle', 'Consolidated dining-session billing and partial payments')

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

        <section class="admin-glass-card p-5">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Billable Dining Sessions</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Create a consolidated invoice for unbilled orders in a dining session. Already-billed orders are locked to prevent double-billing.
            </p>
            <div class="mt-4 divide-y divide-stone-200/70 text-sm dark:divide-stone-800">
                @forelse ($billableSessions as $session)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <p class="font-semibold text-slate-900 dark:text-white">
                                Session #{{ $session->id }} · Table {{ $session->table?->name ?? 'N/A' }} ({{ $session->status }})
                            </p>
                            <p class="text-xs text-slate-500">
                                {{ $session->orders->count() }} unbilled order(s) · Total {{ number_format((float) $session->orders->sum('subtotal'), 0) }} MMK
                            </p>
                        </div>
                        <form method="POST" action="{{ route('admin.invoices.store-for-session', $session) }}">
                            @csrf
                            <button type="submit" class="admin-btn-primary px-3.5 py-2 text-xs">Create Session Invoice</button>
                        </form>
                    </div>
                @empty
                    <p class="py-4 text-xs text-slate-500">No unbilled dining-session orders right now.</p>
                @endforelse
            </div>
        </section>

        <section class="admin-glass-card overflow-hidden">
            <div class="border-b border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Issued Invoices</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="admin-table-head">
                        <tr>
                            <th class="px-5 py-3">Invoice #</th>
                            <th class="px-5 py-3">Session</th>
                            <th class="px-5 py-3">Orders</th>
                            <th class="px-5 py-3 text-right">Total</th>
                            <th class="px-5 py-3 text-right">Paid</th>
                            <th class="px-5 py-3 text-right">Balance</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="admin-table-body">
                        @forelse ($invoices as $inv)
                            <tr class="admin-table-row">
                                <td class="px-5 py-3 font-mono font-semibold">{{ $inv->invoice_number }}</td>
                                <td class="px-5 py-3">#{{ $inv->table_session_id }} ({{ $inv->session?->table?->name ?? '-' }})</td>
                                <td class="px-5 py-3">{{ $inv->invoiceOrders->count() }}</td>
                                <td class="px-5 py-3 text-right font-semibold">{{ number_format((float) $inv->total_amount, 0) }} MMK</td>
                                <td class="px-5 py-3 text-right text-emerald-600">{{ number_format((float) $inv->amount_paid, 0) }} MMK</td>
                                <td class="px-5 py-3 text-right font-semibold">{{ number_format((float) $inv->balance_due, 0) }} MMK</td>
                                <td class="px-5 py-3 uppercase text-xs font-bold">{{ $inv->status }}</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('admin.invoices.show', $inv) }}" class="text-xs font-semibold text-orange-600 hover:underline">Open</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-6 text-center text-xs text-slate-500">No invoices issued yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
