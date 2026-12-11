@extends('admin.layouts.app')

@section('title', $title . ' | Admin Panel')
@section('page-title', $title)
@section('page-subtitle', $resource === 'orders' ? 'Review, update, and remove orders' : 'Manage ' . strtolower($title) . ' records')

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        @if (in_array($resource, ['menus', 'orders', 'categories', 'users'], true))
            <form method="GET" action="{{ route("admin.{$resource}") }}" role="search" class="flex w-full max-w-md gap-2">
                <label for="admin-search" class="sr-only">Search {{ strtolower($title) }}</label>
                <input id="admin-search" type="search" name="q" value="{{ $search ?? '' }}"
                    placeholder="Search {{ strtolower($title) }}..."
                    class="min-w-0 flex-1 rounded-xl border border-stone-200/80 bg-white/75 px-3.5 py-2 text-sm text-stone-800 backdrop-blur outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-900/70 dark:text-stone-100">
                <button type="submit" class="admin-btn-neutral h-auto px-4 py-2 text-sm">Search</button>
            </form>
        @else
            <div></div>
        @endif

        @if ($resource !== 'orders')
            <a href="{{ route("admin.{$resource}.create") }}" class="admin-btn-primary h-auto px-4 py-2.5 text-sm">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Create {{ strtolower($title) }}
            </a>
        @endif
    </div>

    @if (session('success'))
        <p role="status" class="mb-4 rounded-xl border border-green-200/80 bg-green-50/80 p-3 text-sm text-green-800 backdrop-blur dark:border-green-900/50 dark:bg-green-950/50 dark:text-green-300">{{ session('success') }}</p>
    @endif

    @if (session('error'))
        <p role="alert" class="mb-4 rounded-xl border border-red-200/80 bg-red-50/80 p-3 text-sm text-red-800 backdrop-blur dark:border-red-900/50 dark:bg-red-950/50 dark:text-red-300">{{ session('error') }}</p>
    @endif

    @if ($records->isEmpty())
        <div class="admin-glass-card p-8 text-center">
            <p class="text-slate-600 dark:text-slate-300">No {{ strtolower($title) }} records yet.</p>
            @if ($resource !== 'orders')
                <a href="{{ route("admin.{$resource}.create") }}" class="admin-btn-primary mt-4 h-auto px-4 py-2 text-sm">Create the first one</a>
            @endif
        </div>
    @else
        <div class="admin-glass-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="admin-table-head">
                        <tr>
                            @foreach ($columns as $label)
                                <th scope="col" class="px-5 py-3.5">{{ $label }}</th>
                            @endforeach
                            <th scope="col" class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="admin-table-body">
                        @foreach ($records as $record)
                            <tr class="admin-table-row">
                                @foreach ($columns as $key => $label)
                                    <td class="px-5 py-3.5 text-slate-700 dark:text-slate-200">
                                        @if ($resource === 'orders' && $key === 'order_type')
                                            <div class="space-y-0.5 text-xs">
                                                @if ($record->order_type === 'delivery')
                                                    <span class="inline-flex rounded-full bg-purple-50 px-2 py-0.5 font-semibold text-purple-700 dark:bg-purple-950/60 dark:text-purple-300">Delivery</span>
                                                    <p class="font-medium text-slate-800 dark:text-slate-100">{{ $record->customer_name ?? 'Guest' }} @if($record->customer_phone)· {{ $record->customer_phone }}@endif</p>
                                                    @if ($record->delivery_address)
                                                        <p class="max-w-[220px] truncate text-slate-500 dark:text-slate-400" title="{{ $record->delivery_address }}">{{ $record->delivery_address }}</p>
                                                    @endif
                                                @elseif ($record->order_type === 'pickup')
                                                    <span class="inline-flex rounded-full bg-sky-50 px-2 py-0.5 font-semibold text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">Pickup</span>
                                                    @if ($record->customer_name || $record->customer_phone)
                                                        <p class="font-medium text-slate-800 dark:text-slate-100">{{ $record->customer_name ?? 'Walk-in' }} @if($record->customer_phone)· {{ $record->customer_phone }}@endif</p>
                                                    @endif
                                                @else
                                                    <span class="inline-flex rounded-full bg-orange-50 px-2 py-0.5 font-semibold text-orange-700 dark:bg-orange-950/60 dark:text-orange-300">Dine-in</span>
                                                    <p class="font-medium text-slate-800 dark:text-slate-100">{{ $record->table?->name ? 'Table ' . $record->table->name : 'Walk-in' }}</p>
                                                @endif
                                            </div>
                                        @elseif ($resource === 'orders' && $key === 'payment_status')
                                            <div class="space-y-1.5 text-xs">
                                                <span class="inline-flex rounded-full px-2.5 py-0.5 font-semibold {{ $record->payment_status === 'verified' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : ($record->payment_status === 'rejected_refunded' ? 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300') }}">
                                                    {{ $record->payment_status === 'verified' ? 'Verified' : ($record->payment_status === 'rejected_refunded' ? 'Rejected & Refunded' : 'Pending Review') }}
                                                </span>
                                                @if ($record->payment_reference)
                                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Ref: {{ $record->payment_reference }}</p>
                                                @endif
                                                @if ($record->payment_proof_path)
                                                    <a href="{{ asset('storage/' . $record->payment_proof_path) }}" target="_blank" rel="noopener" class="inline-block font-semibold text-orange-600 hover:underline dark:text-orange-400">
                                                        View Slip
                                                    </a>
                                                @endif
                                            </div>
                                        @elseif ($resource === 'orders' && $key === 'table_id')
                                            {{ $record->table?->name ? 'Table ' . $record->table->name : 'Walk-in' }}
                                        @elseif ($resource === 'tables' && $key === 'qr_code_path')
                                            @if ($record->qr_code_path)
                                                @php
                                                    $qrImgSrc = asset('storage/' . $record->qr_code_path) . '?v=' . ($record->updated_at?->timestamp ?? time());
                                                @endphp
                                                <div class="flex flex-wrap items-center gap-2.5">
                                                    <button
                                                        type="button"
                                                        data-qr-view
                                                        data-qr-table="Table {{ $record->name }}"
                                                        data-qr-capacity="Seats {{ $record->capacity }} {{ (int) $record->capacity === 1 ? 'guest' : 'guests' }}"
                                                        data-qr-src="{{ $qrImgSrc }}"
                                                        data-qr-download="{{ route('tables.qr', $record->public_token) }}"
                                                        data-qr-print="{{ route('admin.tables.qr.print', $record->id) }}"
                                                        data-qr-menu-url="{{ $record->menu_url }}"
                                                        title="View QR code"
                                                        aria-label="View QR code for Table {{ $record->name }}"
                                                        class="rounded-lg transition hover:scale-105 focus:outline-none focus:ring-2 focus:ring-orange-500"
                                                    >
                                                        <img src="{{ $qrImgSrc }}" alt="QR code for Table {{ $record->name }}" class="h-12 w-12 rounded-lg border border-slate-200 bg-white object-contain p-0.5 dark:border-slate-700">
                                                    </button>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <button
                                                            type="button"
                                                            data-qr-view
                                                            data-qr-table="Table {{ $record->name }}"
                                                            data-qr-capacity="Seats {{ $record->capacity }} {{ (int) $record->capacity === 1 ? 'guest' : 'guests' }}"
                                                            data-qr-src="{{ $qrImgSrc }}"
                                                            data-qr-download="{{ route('tables.qr', $record->public_token) }}"
                                                            data-qr-print="{{ route('admin.tables.qr.print', $record->id) }}"
                                                            data-qr-menu-url="{{ $record->menu_url }}"
                                                            class="admin-btn-primary"
                                                        >
                                                            View
                                                        </button>
                                                        <a href="{{ route('admin.tables.qr.print', $record->id) }}" class="admin-btn-neutral">
                                                            Print
                                                        </a>
                                                        <form method="POST" action="{{ route('admin.tables.qr.generate', $record->id) }}">
                                                            @csrf
                                                            <button type="submit" class="admin-btn-info">
                                                                Regenerate
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            @else
                                                <form method="POST" action="{{ route('admin.tables.qr.generate', $record->id) }}">
                                                    @csrf
                                                    <button type="submit" class="admin-btn-info">
                                                        Generate QR
                                                    </button>
                                                </form>
                                            @endif
                                        @elseif ($resource === 'menus' && $key === 'image_url')
                                            @if ($record->image_url)
                                                @php
                                                    $rawImageUrl = trim($record->image_url);
                                                    $imageUrl = str_starts_with($rawImageUrl, 'http://') ||
                                                        str_starts_with($rawImageUrl, 'https://') ||
                                                        str_starts_with($rawImageUrl, '//') ||
                                                        str_starts_with($rawImageUrl, 'data:')
                                                        ? $rawImageUrl
                                                        : (str_starts_with($rawImageUrl, '/')
                                                            ? asset(ltrim($rawImageUrl, '/'))
                                                            : asset(str_starts_with($rawImageUrl, 'storage/') ? $rawImageUrl : 'storage/' . ltrim($rawImageUrl, '/')));
                                                @endphp
                                                <img src="{{ $imageUrl }}" alt="{{ $record->name }}" class="h-12 w-12 rounded-xl border border-slate-200 object-cover dark:border-slate-700">
                                            @else
                                                <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl border border-slate-200/70 bg-slate-100/80 text-[10px] font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">No img</span>
                                            @endif
                                        @elseif ($resource === 'tables' && $key === 'status')
                                            <form method="POST" action="{{ route('admin.tables.status', $record->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <label for="table-status-{{ $record->id }}" class="sr-only">Table status</label>
                                                <select
                                                    id="table-status-{{ $record->id }}"
                                                    name="status"
                                                    onchange="this.form.submit()"
                                                    class="rounded-lg border px-2.5 py-1.5 text-xs font-semibold outline-none transition {{ $record->status === 'available' ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/60 dark:text-emerald-300' : ($record->status === 'occupied' ? 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/60 dark:text-amber-300' : 'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300') }}"
                                                >
                                                    <option value="available" @selected($record->status === 'available')>Available</option>
                                                    <option value="occupied" @selected($record->status === 'occupied')>Occupied</option>
                                                    <option value="reserved" @selected($record->status === 'reserved')>Reserved</option>
                                                </select>
                                            </form>
                                        @elseif ($resource === 'orders' && $key === 'status')
                                            <div class="flex flex-wrap items-center gap-2">
                                                <form method="POST" action="{{ route('admin.orders.status', $record->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label for="order-status-{{ $record->id }}" class="sr-only">Order status</label>
                                                    <select
                                                        id="order-status-{{ $record->id }}"
                                                        name="status"
                                                        onchange="this.form.submit()"
                                                        class="rounded-lg border px-2.5 py-1.5 text-xs font-semibold outline-none transition {{ $record->status === 'completed' ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/60 dark:text-emerald-300' : ($record->status === 'out_for_delivery' ? 'border-purple-200 bg-purple-50 text-purple-700 dark:border-purple-900/50 dark:bg-purple-950/60 dark:text-purple-300' : ($record->status === 'in_progress' ? 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900/50 dark:bg-blue-950/60 dark:text-blue-300' : ($record->status === 'cancelled' ? 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/50 dark:bg-red-950/60 dark:text-red-300' : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/60 dark:text-amber-300'))) }}"
                                                    >
                                                        <option value="pending" @selected($record->status === 'pending')>Pending</option>
                                                        <option value="in_progress" @selected($record->status === 'in_progress')>In progress</option>
                                                        <option value="out_for_delivery" @selected($record->status === 'out_for_delivery')>Out for delivery</option>
                                                        <option value="completed" @selected($record->status === 'completed')>Completed</option>
                                                        <option value="cancelled" @selected($record->status === 'cancelled')>Cancelled</option>
                                                    </select>
                                                </form>
                                                @if ($record->status === 'pending' && $record->payment_status === 'pending')
                                                    <form method="POST" action="{{ route('admin.orders.payment.review', $record->id) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="action" value="accept">
                                                        <button type="submit" class="admin-btn-primary">
                                                            Accept
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.orders.payment.review', $record->id) }}" onsubmit="return confirm('Reject this payment and mark for refund?')">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="action" value="reject_refund">
                                                        <button type="submit" class="admin-btn-danger">
                                                            Reject &amp; Refund
                                                        </button>
                                                    </form>
                                                @elseif ($record->status === 'pending')
                                                    <form method="POST" action="{{ route('admin.orders.status', $record->id) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="in_progress">
                                                        <button type="submit" class="admin-btn-primary">
                                                            Accept
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @elseif ($key === 'is_available')
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $record->is_available ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                                {{ $record->is_available ? 'Available' : 'Hidden' }}
                                            </span>
                                        @elseif ($key === 'price' || $key === 'subtotal')
                                            <span class="font-semibold text-slate-900 dark:text-white">${{ number_format((float) $record->{$key}, 2) }}</span>
                                        @else
                                            {{ $record->{$key} ?? '—' }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-5 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route("admin.{$resource}.edit", $record->id) }}" title="Edit {{ strtolower($title) }}" aria-label="Edit {{ strtolower($title) }} {{ $record->id }}" class="admin-btn-neutral">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16 4 4 4M4 20l4-.8L19 8a2.1 2.1 0 00-3-3L5 16l-1 4z" />
                                            </svg>
                                            <span>{{ $resource === 'orders' ? 'Inspect' : 'Edit' }}</span>
                                        </a>
                                        <form method="POST" action="{{ route("admin.{$resource}.destroy", $record->id) }}"
                                            onsubmit="return confirm('Delete this record?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete {{ strtolower($title) }}" aria-label="Delete {{ strtolower($title) }} {{ $record->id }}" class="admin-btn-danger">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" />
                                                </svg>
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-4">{{ $records->links() }}</div>
    @endif

    @if ($resource === 'tables')
        <div
            id="admin-qr-modal"
            class="fixed inset-0 z-50 hidden items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="admin-qr-modal-title"
        >
            <div class="fixed inset-0 bg-stone-950/60 backdrop-blur-sm" data-qr-modal-close></div>

            <div class="relative z-10 w-full max-w-sm rounded-3xl border border-stone-200 bg-white p-6 text-center shadow-2xl dark:border-stone-800 dark:bg-stone-900">
                <button
                    type="button"
                    data-qr-modal-close
                    aria-label="Close QR preview"
                    class="absolute right-4 top-4 rounded-lg p-1.5 text-stone-400 transition hover:bg-stone-100 hover:text-stone-700 dark:hover:bg-stone-800 dark:hover:text-stone-200"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <span class="inline-flex items-center rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                    Table QR Code
                </span>
                <h3 id="admin-qr-modal-title" class="mt-2 text-xl font-bold text-stone-900 dark:text-white" data-qr-modal-table></h3>
                <p class="text-xs text-stone-500 dark:text-stone-400" data-qr-modal-capacity></p>

                <div class="mt-4 flex justify-center rounded-2xl border border-stone-200 bg-stone-50 p-3 dark:border-stone-800 dark:bg-stone-950/60">
                    <img src="" alt="Table QR Code" class="max-h-72 w-auto rounded-xl object-contain" data-qr-modal-img>
                </div>

                <p class="mt-3 break-all text-[11px] text-stone-400 dark:text-stone-500" data-qr-modal-url></p>

                <div class="mt-5 flex items-center justify-center gap-2">
                    <a href="#" class="admin-btn-neutral flex-1 justify-center py-2" data-qr-modal-download>
                        Download PNG
                    </a>
                    <a href="#" class="admin-btn-primary flex-1 justify-center py-2" data-qr-modal-print>
                        Print
                    </a>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById('admin-qr-modal');
                if (!modal) return;

                const titleEl = modal.querySelector('[data-qr-modal-table]');
                const capEl = modal.querySelector('[data-qr-modal-capacity]');
                const imgEl = modal.querySelector('[data-qr-modal-img]');
                const urlEl = modal.querySelector('[data-qr-modal-url]');
                const downloadEl = modal.querySelector('[data-qr-modal-download]');
                const printEl = modal.querySelector('[data-qr-modal-print]');

                const closeModal = () => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                };

                document.querySelectorAll('[data-qr-view]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        titleEl.textContent = btn.dataset.qrTable || '';
                        capEl.textContent = btn.dataset.qrCapacity || '';
                        imgEl.src = btn.dataset.qrSrc || '';
                        imgEl.alt = btn.dataset.qrTable ? `${btn.dataset.qrTable} QR Code` : 'Table QR Code';
                        urlEl.textContent = btn.dataset.qrMenuUrl || '';
                        downloadEl.href = btn.dataset.qrDownload || '#';
                        printEl.href = btn.dataset.qrPrint || '#';
                        modal.classList.remove('hidden');
                        modal.classList.add('flex');
                    });
                });

                modal.querySelectorAll('[data-qr-modal-close]').forEach((el) => {
                    el.addEventListener('click', closeModal);
                });

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                        closeModal();
                    }
                });
            });
        </script>
    @endif
@endsection
