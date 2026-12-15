@extends('admin.layouts.app')

@section('title', ($record ? 'Edit ' : 'Create ') . $title . ' | Admin Panel')
@section('page-title', ($record ? 'Edit ' : 'Create ') . $title)
@section('page-subtitle', $record ? "Update {$title} #{$record->id}" : "Add a new " . strtolower($title) . ' record')

@section('content')
    <div class="w-full">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route("admin.{$resource}") }}"
                class="inline-flex items-center gap-2 rounded-xl border border-stone-200/80 bg-white/70 px-3.5 py-2 text-sm font-medium text-stone-700 shadow-sm backdrop-blur transition hover:bg-white hover:text-orange-600 dark:border-stone-700 dark:bg-stone-800/70 dark:text-stone-200 dark:hover:bg-stone-800"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Back to {{ strtolower($title) }}
            </a>

            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $record ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300' : 'bg-orange-50 text-orange-700 dark:bg-orange-950/50 dark:text-orange-300' }}">
                {{ $record ? 'Editing #' . $record->id : 'New ' . $title }}
            </span>
        </div>

        @if (session('success'))
            <p role="status" class="mb-4 rounded-xl border border-green-200/80 bg-green-50/80 p-3 text-sm text-green-800 backdrop-blur dark:border-green-900/50 dark:bg-green-950/50 dark:text-green-300">{{ session('success') }}</p>
        @endif

        @if ($resource === 'orders' && $record)
            <section class="admin-glass-card mb-6 p-6 sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-200/70 pb-4 dark:border-stone-700/60">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Payment &amp; Order Inspection</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Verify the MMQR payment before accepting or rejecting &amp; refunding.</p>
                    </div>
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $record->payment_status === 'verified' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : ($record->payment_status === 'rejected_refunded' ? 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300') }}">
                        Payment: {{ $record->payment_status === 'verified' ? 'Verified' : ($record->payment_status === 'rejected_refunded' ? 'Rejected & Refunded' : 'Pending Review') }}
                    </span>
                </div>

                <div class="mt-5 grid gap-6 md:grid-cols-2">
                    <div class="space-y-2 text-sm text-slate-700 dark:text-slate-300">
                        <p><span class="font-semibold text-slate-900 dark:text-white">Order Type:</span> {{ ucfirst(str_replace('_', '-', $record->order_type ?? 'dine_in')) }}</p>
                        @if ($record->table)
                            <p><span class="font-semibold text-slate-900 dark:text-white">Table:</span> Table {{ $record->table->name }}</p>
                        @endif
                        @if ($record->session)
                            <p>
                                <span class="font-semibold text-slate-900 dark:text-white">Dining Session:</span>
                                #{{ $record->session->id }} (Code {{ $record->session->join_code }} · {{ ucfirst($record->session->status) }})
                                — Session Total: {{ number_format((float) $record->session->orders->where('status', '!=', 'cancelled')->sum('subtotal'), 0) }} MMK
                            </p>
                        @endif
                        @if ($record->customer_name)
                            <p><span class="font-semibold text-slate-900 dark:text-white">Customer:</span> {{ $record->customer_name }}</p>
                        @endif
                        @if ($record->customer_phone)
                            <p><span class="font-semibold text-slate-900 dark:text-white">Phone:</span> {{ $record->customer_phone }}</p>
                        @endif
                        @if ($record->delivery_area_name)
                            <p><span class="font-semibold text-slate-900 dark:text-white">Delivery Area:</span> {{ $record->delivery_area_name }}</p>
                        @endif
                        @if ($record->delivery_address)
                            <p><span class="font-semibold text-slate-900 dark:text-white">Delivery Address:</span> {{ $record->delivery_address }}</p>
                        @endif
                        @if ((float) ($record->delivery_fee ?? 0) > 0)
                            <p><span class="font-semibold text-slate-900 dark:text-white">Delivery Fee Applied:</span> {{ number_format((float) $record->delivery_fee, 0) }} MMK</p>
                        @endif
                        <p><span class="font-semibold text-slate-900 dark:text-white">Payment Method:</span> {{ strtoupper($record->payment_method ?? 'mmqr') }}</p>
                        <p><span class="font-semibold text-slate-900 dark:text-white">Transaction Ref:</span> {{ $record->payment_reference ?: '—' }}</p>
                        @if ($record->paymentReviewer)
                            <p><span class="font-semibold text-slate-900 dark:text-white">Reviewed By:</span> {{ $record->paymentReviewer->name }} ({{ $record->payment_reviewed_at?->format('M j, H:i') }})</p>
                        @endif
                        @if ($record->cashCollector)
                            <p><span class="font-semibold text-slate-900 dark:text-white">Cash Collected By:</span> {{ $record->cashCollector->name }} at {{ ucfirst($record->cash_collection_point ?? 'counter') }} ({{ $record->cash_collected_at?->format('M j, H:i') }})</p>
                        @endif
                        @if ($record->rejection_reason)
                            <p class="rounded-lg bg-red-50 p-2.5 text-xs text-red-700 dark:bg-red-950/40 dark:text-red-300">
                                <span class="font-semibold">Rejection / Refund Reason:</span> {{ $record->rejection_reason }}
                            </p>
                        @endif
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Payment Screenshot / Slip</p>
                        @if ($record->payment_proof_path)
                            <a href="{{ asset('storage/' . $record->payment_proof_path) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-stone-200 bg-white p-2 dark:border-stone-700 dark:bg-stone-900">
                                <img src="{{ asset('storage/' . $record->payment_proof_path) }}" alt="Payment proof for {{ $record->order_number }}" class="max-h-56 w-full rounded-lg object-contain">
                            </a>
                        @else
                            <div class="flex h-36 items-center justify-center rounded-xl border border-dashed border-stone-300 text-xs text-slate-500 dark:border-stone-700 dark:text-slate-400">
                                No screenshot uploaded
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-6 flex flex-col gap-3 border-t border-stone-200/70 pt-5 sm:flex-row sm:items-end dark:border-stone-700/60">
                    <form method="POST" action="{{ route('admin.orders.payment.review', $record->id) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action" value="accept">
                        <button type="submit" class="admin-btn-primary h-auto px-4 py-2.5 text-sm">
                            Verify Payment &amp; Accept Order
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.orders.payment.review', $record->id) }}" class="flex flex-1 flex-wrap items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action" value="reject_refund">
                        <input
                            type="text"
                            name="rejection_reason"
                            value="{{ old('rejection_reason', $record->rejection_reason) }}"
                            placeholder="Reason for rejection / refund (optional)"
                            class="min-w-[200px] flex-1 rounded-xl border border-stone-300/80 bg-white/75 px-3 py-2 text-sm text-stone-900 outline-none focus:border-red-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                        >
                        <button type="submit" class="admin-btn-danger h-auto px-4 py-2.5 text-sm" onclick="return confirm('Reject this payment and mark order for refund?')">
                            Reject &amp; Refund
                        </button>
                    </form>
                </div>
            </section>
        @endif

        <form method="POST"
            action="{{ $record ? route("admin.{$resource}.update", $record->id) : route("admin.{$resource}.store") }}"
            enctype="multipart/form-data"
            class="admin-glass-card p-6 sm:p-8">
            @csrf
            @if ($record)
                @method('PUT')
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-6 rounded-xl border border-red-200/80 bg-red-50/80 p-4 text-sm text-red-800 backdrop-blur dark:border-red-900/50 dark:bg-red-950/50 dark:text-red-300">
                    <p class="font-semibold">Please fix the following:</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($resource === 'orders' && $record)
                <section class="admin-glass-subcard mb-6 p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Order {{ $record->order_number }}</h2>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $record->created_at?->format('M j, Y H:i') }}</span>
                    </div>
                    <ul class="mt-3 divide-y divide-slate-200/60 text-sm text-slate-700 dark:divide-slate-700/60 dark:text-slate-300">
                        @foreach ($record->items as $item)
                            <li class="py-2">
                                <div class="flex justify-between gap-3">
                                    <span>{{ $item->quantity }} × {{ $item->menu?->name ?? 'Removed menu item' }}</span>
                                    <span class="font-medium">{{ number_format((float) $item->unit_price * $item->quantity, 0) }} MMK</span>
                                </div>
                                @if ($item->notes)
                                    <p class="mt-0.5 text-xs font-medium text-amber-700 dark:text-amber-300">
                                        Kitchen instruction: {{ $item->notes }}
                                    </p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @php
                        $itemsSubtotal = (float) ($record->items_subtotal ?? 0) > 0
                            ? (float) $record->items_subtotal
                            : $record->items->sum(fn ($item) => (float) $item->unit_price * (int) $item->quantity);
                        $discountAmount = (float) ($record->discount_amount ?? 0);
                        $deliveryFee = (float) ($record->delivery_fee ?? 0);
                        $taxAmount = (float) ($record->tax_amount ?? 0);
                        $taxRate = (float) ($record->tax_rate ?? 0);
                    @endphp
                    <div class="mt-3 space-y-1.5 border-t border-stone-200/70 pt-3 text-sm dark:border-stone-700/60">
                        <p class="flex justify-between text-slate-600 dark:text-slate-300">
                            <span>Items Subtotal</span>
                            <span class="font-medium">{{ number_format($itemsSubtotal, 0) }} MMK</span>
                        </p>
                        @if ($discountAmount > 0)
                            <p class="flex justify-between text-emerald-600 dark:text-emerald-400">
                                <span>Coupon Discount</span>
                                <span class="font-medium">-{{ number_format($discountAmount, 0) }} MMK</span>
                            </p>
                        @endif
                        @if ($deliveryFee > 0 || $record->order_type === 'delivery')
                            <p class="flex justify-between text-slate-600 dark:text-slate-300">
                                <span>Delivery Fee</span>
                                <span class="font-medium">{{ number_format($deliveryFee, 0) }} MMK</span>
                            </p>
                        @endif
                        @if ($taxAmount > 0 || $taxRate > 0)
                            <p class="flex justify-between text-slate-600 dark:text-slate-300">
                                <span>Tax ({{ number_format($taxRate, 2) }}%)</span>
                                <span class="font-medium">{{ number_format($taxAmount, 0) }} MMK</span>
                            </p>
                        @endif
                        <p class="flex justify-between pt-1 text-base font-bold text-stone-900 dark:text-white">
                            <span>Total</span>
                            <span class="text-orange-600 dark:text-orange-400">{{ number_format((float) $record->subtotal, 0) }} MMK</span>
                        </p>
                    </div>
                    @if ($record->receipt)
                        <div class="mt-3 flex items-center justify-between border-t border-stone-200/70 pt-3 text-xs dark:border-stone-700/60">
                            <span class="font-mono text-slate-600 dark:text-slate-300">Receipt: {{ $record->receipt->receipt_number }}</span>
                            <a href="{{ route('admin.orders.receipt', $record->id) }}" target="_blank" class="inline-flex items-center rounded-lg bg-stone-900 px-3 py-1.5 font-semibold text-white hover:bg-stone-800 dark:bg-orange-500 dark:hover:bg-orange-600">
                                View / Print Receipt
                            </a>
                        </div>
                    @endif
                </section>
            @endif

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                @foreach ($fields as $name => $field)
                    @php
                        $value = $field['type'] === 'password'
                            ? ''
                            : old($name, $record?->{$name} ?? ($field['default'] ?? ($name === 'is_available' ? true : null)));
                        $isFullWidth = in_array($field['type'], ['textarea', 'file', 'checkbox'], true) || count($fields) === 1;
                        $inputClasses = 'w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 backdrop-blur outline-none transition placeholder:text-stone-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100 dark:placeholder:text-stone-500';
                    @endphp
                    <div class="{{ $isFullWidth ? 'sm:col-span-2' : '' }}" data-field-name="{{ $name }}">
                        @if ($field['type'] === 'checkbox')
                            <label class="admin-glass-subcard flex cursor-pointer items-center justify-between gap-4 p-4">
                                <div>
                                    <span class="block text-sm font-semibold text-stone-800 dark:text-stone-100">{{ $field['label'] }}</span>
                                    <span class="block text-xs text-stone-500 dark:text-stone-400">Toggle visibility for customer ordering</span>
                                </div>
                                <input type="checkbox" name="{{ $name }}" value="1" @checked((bool) $value)
                                    class="h-5 w-5 rounded-md border-stone-300 text-orange-500 focus:ring-orange-500 dark:border-stone-600 dark:bg-stone-800">
                            </label>
                        @else
                            <label for="{{ $name }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                {{ $field['label'] }}
                                @if ($field['required'] ?? false)
                                    <span class="text-red-500">*</span>
                                @endif
                            </label>

                            @if ($field['type'] === 'textarea')
                                <textarea id="{{ $name }}" name="{{ $name }}" rows="3"
                                    class="{{ $inputClasses }}"
                                    @required($field['required'] ?? false)>{{ $value }}</textarea>
                            @elseif ($field['type'] === 'file')
                                <div class="admin-glass-subcard flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                                    @php
                                        $currentImage = null;
                                        if ($record && $record->image_url) {
                                            $currentImage = str_starts_with($record->image_url, 'http')
                                                ? $record->image_url
                                                : asset(ltrim(str_starts_with($record->image_url, 'storage/') ? $record->image_url : 'storage/' . ltrim($record->image_url, '/'), '/'));
                                        }
                                    @endphp
                                    <img
                                        id="preview-{{ $name }}"
                                        src="{{ $currentImage ?? '' }}"
                                        alt="Current menu image"
                                        class="h-24 w-24 shrink-0 rounded-xl border border-slate-200 object-cover dark:border-slate-700 {{ $currentImage ? '' : 'hidden' }}"
                                    >
                                    <div class="min-w-0 flex-1">
                                        <input id="{{ $name }}" name="{{ $name }}" type="file" accept="{{ $field['accept'] ?? '' }}"
                                            data-image-preview-input="preview-{{ $name }}"
                                            class="w-full rounded-xl border border-stone-300/80 bg-white/75 p-2 text-sm text-stone-700 file:mr-3 file:rounded-lg file:border-0 file:bg-orange-50 file:px-3 py-1.5 file:text-xs file:font-semibold file:text-orange-700 hover:file:bg-orange-100 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-200 dark:file:bg-orange-950/60 dark:file:text-orange-300">
                                        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">Optional image, up to 5 MB. Leave empty to keep the current image.</p>
                                    </div>
                                </div>
                            @elseif ($field['type'] === 'searchable_select')
                                @php
                                    $selectedLabel = filled($value)
                                        ? ($field['options'][$value] ?? $value)
                                        : ($field['placeholder'] ?? 'Select an option...');
                                @endphp
                                <div class="relative" data-admin-searchable-select>
                                    <input type="hidden" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}" data-ss-input>
                                    <button
                                        type="button"
                                        data-ss-trigger
                                        aria-haspopup="listbox"
                                        aria-expanded="false"
                                        class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-left text-sm font-medium text-stone-900 backdrop-blur outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                                    >
                                        <span data-ss-label class="truncate {{ filled($value) ? 'text-stone-900 dark:text-stone-100' : 'text-stone-400 dark:text-stone-500' }}">{{ $selectedLabel }}</span>
                                        <svg class="h-4 w-4 shrink-0 text-orange-500 transition-transform duration-150" data-ss-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>

                                    <div data-ss-panel class="absolute left-0 right-0 z-30 mt-1.5 hidden overflow-hidden rounded-2xl border border-orange-200/80 bg-white/95 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95" role="listbox">
                                        <div class="border-b border-orange-100/80 p-2 dark:border-stone-800">
                                            <input
                                                type="search"
                                                data-ss-search
                                                placeholder="Search {{ strtolower($field['label']) }}..."
                                                class="w-full rounded-xl border border-stone-200 bg-stone-50/90 px-3 py-1.5 text-sm text-stone-800 outline-none focus:border-orange-400 focus:bg-white focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/90 dark:text-stone-100 dark:placeholder:text-stone-500"
                                            >
                                        </div>
                                        <ul class="max-h-56 overflow-y-auto p-1.5" data-ss-list>
                                            @if ($field['nullable'] ?? false)
                                                <li data-ss-option-item data-ss-text="no category none">
                                                    <button
                                                        type="button"
                                                        data-ss-option=""
                                                        data-ss-option-label="{{ $field['placeholder'] ?? 'No category' }}"
                                                        class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition {{ blank($value) ? 'bg-orange-500 font-semibold text-white' : 'text-stone-500 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-400 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                                    >
                                                        No category
                                                    </button>
                                                </li>
                                            @endif
                                            @foreach ($field['options'] as $optionValue => $optionLabel)
                                                <li data-ss-option-item data-ss-text="{{ strtolower((string) $optionLabel) }}" class="mt-0.5">
                                                    <button
                                                        type="button"
                                                        data-ss-option="{{ $optionValue }}"
                                                        data-ss-option-label="{{ $optionLabel }}"
                                                        class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-sm transition {{ (string) $value === (string) $optionValue ? 'bg-orange-500 font-semibold text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                                    >
                                                        <span>{{ $optionLabel }}</span>
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                        <p data-ss-empty class="hidden px-3 py-2.5 text-center text-xs text-slate-500 dark:text-slate-400">
                                            No matching {{ strtolower($field['label']) }}.
                                        </p>
                                    </div>
                                </div>
                            @elseif ($field['type'] === 'checkbox')
                                <label class="inline-flex cursor-pointer items-center gap-2.5 rounded-xl border border-stone-200/80 bg-white/60 px-3.5 py-2.5 text-sm font-medium text-stone-800 dark:border-stone-700 dark:bg-stone-800/60 dark:text-stone-100">
                                    <input
                                        id="{{ $name }}"
                                        name="{{ $name }}"
                                        type="checkbox"
                                        value="1"
                                        @checked((bool) old($name, $record ? $record->{$name} : ($field['default'] ?? false)))
                                        class="h-4 w-4 rounded border-stone-300 text-orange-600 focus:ring-orange-500"
                                    >
                                    <span>{{ $field['label'] }}</span>
                                </label>
                            @elseif ($field['type'] === 'select')
                                @php
                                    $selectOptions = ($field['nullable'] ?? false)
                                        ? (['' => 'No table'] + $field['options'])
                                        : $field['options'];
                                    $selectedOptValue = array_key_exists((string) $value, $selectOptions)
                                        ? (string) $value
                                        : (string) (array_key_first($selectOptions) ?? '');
                                    $selectedOptLabel = $selectOptions[$selectedOptValue] ?? 'Select...';
                                @endphp
                                <div class="relative" data-admin-orange-select>
                                    <input type="hidden" id="{{ $name }}" name="{{ $name }}" value="{{ $selectedOptValue }}" data-os-input>
                                    <button
                                        type="button"
                                        data-os-trigger
                                        aria-haspopup="listbox"
                                        aria-expanded="false"
                                        class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-left text-sm font-medium text-stone-900 backdrop-blur outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                                    >
                                        <span data-os-label class="truncate">{{ $selectedOptLabel }}</span>
                                        <svg class="h-4 w-4 shrink-0 text-orange-500 transition-transform duration-150" data-os-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                    <div data-os-panel role="listbox" class="absolute left-0 right-0 z-30 mt-1.5 hidden overflow-hidden rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95">
                                        <ul class="max-h-56 overflow-y-auto">
                                            @foreach ($selectOptions as $optionValue => $optionLabel)
                                                <li class="{{ ! $loop->first ? 'mt-0.5' : '' }}">
                                                    <button
                                                        type="button"
                                                        data-os-option="{{ $optionValue }}"
                                                        data-os-option-label="{{ $optionLabel }}"
                                                        class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-sm transition {{ $selectedOptValue === (string) $optionValue ? 'bg-orange-500 font-semibold text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                                    >
                                                        <span>{{ $optionLabel }}</span>
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            @else
                                <input id="{{ $name }}" name="{{ $name }}" type="{{ $field['type'] }}"
                                    value="{{ $value }}" class="{{ $inputClasses }}"
                                    @required($field['required'] ?? false)
                                    @if (isset($field['step'])) step="{{ $field['step'] }}" @endif
                                    @if (isset($field['min'])) min="{{ $field['min'] }}" @endif
                                    @if (isset($field['max'])) max="{{ $field['max'] }}" @endif>
                            @endif
                        @endif
                        @error($name)
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            @if ($errors->has('is_reservable'))
                <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50/90 p-3 text-xs text-amber-900 dark:border-amber-600/40 dark:bg-amber-950/50 dark:text-amber-200">
                    <label class="inline-flex cursor-pointer items-center gap-2 font-semibold">
                        <input type="checkbox" name="force_confirm" value="1" class="h-4 w-4 rounded border-amber-400 text-orange-600 focus:ring-orange-500">
                        <span>Confirm anyway (existing confirmed reservations will remain valid)</span>
                    </label>
                </div>
            @endif

            <div class="mt-7 flex flex-wrap items-center justify-end gap-3 border-t border-stone-200/70 pt-5 dark:border-stone-700/60">
                <a href="{{ route("admin.{$resource}") }}" class="rounded-xl border border-stone-200/80 bg-white/75 px-4 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-white dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-200 dark:hover:bg-stone-800">Cancel</a>
                <button type="submit" class="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600">
                    {{ $record ? 'Save changes' : 'Create ' . strtolower($title) }}
                </button>
            </div>
        </form>
    </div>

    @if ($resource === 'tables' && $record)
        <div id="table-blocks" class="admin-glass-card mx-auto mt-6 max-w-4xl p-6 sm:p-8 space-y-5">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Table Blocks (Maintenance &amp; Private Events)</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Block Table {{ $record->name }} for a specific date/time range. Blocked tables are excluded from customer reservation availability during that period.
                </p>
            </div>

            @if ($errors->has('starts_at'))
                <div role="alert" class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-600/40 dark:bg-amber-950/50 dark:text-amber-200">
                    {{ $errors->first('starts_at') }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.tables.blocks.store', $record->id) }}" class="grid gap-4 sm:grid-cols-3">
                @csrf
                <div>
                    <label for="block_starts_at" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">Start Date &amp; Time</label>
                    <input id="block_starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at') }}" required class="{{ $inputClasses }}">
                </div>
                <div>
                    <label for="block_ends_at" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">End Date &amp; Time</label>
                    <input id="block_ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at') }}" required class="{{ $inputClasses }}">
                </div>
                <div>
                    <label for="block_reason" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">Reason (Optional)</label>
                    <input id="block_reason" name="reason" type="text" maxlength="255" value="{{ old('reason') }}" placeholder="Maintenance, VIP event..." class="{{ $inputClasses }}">
                </div>
                @if ($errors->has('starts_at'))
                    <div class="sm:col-span-3">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-amber-800 dark:text-amber-200">
                            <input type="checkbox" name="force_confirm" value="1" class="h-4 w-4 rounded border-amber-400 text-orange-600">
                            <span>Force block anyway (keep overlapping confirmed reservations valid)</span>
                        </label>
                    </div>
                @endif
                <div class="sm:col-span-3 flex justify-end">
                    <button type="submit" class="admin-btn-primary px-4 py-2 text-sm">Add Block</button>
                </div>
            </form>

            <div class="space-y-2">
                @forelse ($record->blocks ?? [] as $block)
                    <div class="admin-glass-subcard flex flex-wrap items-center justify-between gap-3 p-3 text-xs">
                        <div>
                            <p class="font-semibold text-slate-900 dark:text-white">
                                {{ $block->starts_at->format('M j, Y g:i A') }} &ndash; {{ $block->ends_at->format('M j, Y g:i A') }}
                            </p>
                            @if ($block->reason)
                                <p class="text-slate-500 dark:text-slate-400">{{ $block->reason }}</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('admin.tables.blocks.destroy', [$record->id, $block->id]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="admin-btn-danger px-3 py-1 text-xs">Remove</button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 dark:text-slate-400">No active or scheduled blocks for this table.</p>
                @endforelse
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-image-preview-input]').forEach((fileInput) => {
                const preview = document.getElementById(fileInput.dataset.imagePreviewInput);
                if (!preview) return;
                fileInput.addEventListener('change', () => {
                    const file = fileInput.files && fileInput.files[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        preview.src = e.target.result;
                        preview.classList.remove('hidden');
                    };
                    reader.readAsDataURL(file);
                });
            });

            document.querySelectorAll('[data-admin-searchable-select]').forEach((wrapper) => {
                const input = wrapper.querySelector('[data-ss-input]');
                const trigger = wrapper.querySelector('[data-ss-trigger]');
                const label = wrapper.querySelector('[data-ss-label]');
                const panel = wrapper.querySelector('[data-ss-panel]');
                const search = wrapper.querySelector('[data-ss-search]');
                const chevron = wrapper.querySelector('[data-ss-chevron]');
                const items = Array.from(wrapper.querySelectorAll('[data-ss-option-item]'));
                const empty = wrapper.querySelector('[data-ss-empty]');

                if (!input || !trigger || !label || !panel) return;

                const filterItems = (query) => {
                    const q = (query || '').toLowerCase().trim();
                    let visible = 0;
                    items.forEach((li) => {
                        const text = li.dataset.ssText || '';
                        const matches = q === '' || text.includes(q);
                        li.classList.toggle('hidden', !matches);
                        if (matches) visible += 1;
                    });
                    if (empty) empty.classList.toggle('hidden', visible > 0);
                };

                const closePanel = () => {
                    panel.classList.add('hidden');
                    trigger.setAttribute('aria-expanded', 'false');
                    chevron?.classList.remove('rotate-180');
                };

                trigger.addEventListener('click', () => {
                    const isHidden = panel.classList.contains('hidden');
                    panel.classList.toggle('hidden', !isHidden);
                    trigger.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                    chevron?.classList.toggle('rotate-180', isHidden);
                    if (isHidden && search) {
                        search.value = '';
                        filterItems('');
                        search.focus();
                    }
                });

                if (search) {
                    search.addEventListener('input', () => filterItems(search.value));
                }

                wrapper.addEventListener('click', (event) => {
                    const opt = event.target.closest('[data-ss-option]');
                    if (!opt) return;
                    const val = opt.dataset.ssOption || '';
                    input.value = val;
                    label.textContent = opt.dataset.ssOptionLabel || 'No category';
                    label.className = val
                        ? 'text-stone-900 dark:text-stone-100'
                        : 'text-stone-400 dark:text-stone-500';

                    wrapper.querySelectorAll('[data-ss-option]').forEach((btn) => {
                        const active = btn === opt;
                        btn.className = active
                            ? 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-sm transition bg-orange-500 font-semibold text-white'
                            : 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-sm transition text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300';
                    });

                    closePanel();
                });

                document.addEventListener('click', (event) => {
                    if (!wrapper.contains(event.target)) {
                        closePanel();
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') closePanel();
                });
            });

            document.querySelectorAll('[data-admin-orange-select]').forEach((wrapper) => {
                const input = wrapper.querySelector('[data-os-input]');
                const trigger = wrapper.querySelector('[data-os-trigger]');
                const label = wrapper.querySelector('[data-os-label]');
                const panel = wrapper.querySelector('[data-os-panel]');
                const chevron = wrapper.querySelector('[data-os-chevron]');
                if (!input || !trigger || !label || !panel) return;

                const closePanel = () => {
                    panel.classList.add('hidden');
                    trigger.setAttribute('aria-expanded', 'false');
                    chevron?.classList.remove('rotate-180');
                };

                trigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isHidden = panel.classList.contains('hidden');
                    panel.classList.toggle('hidden', !isHidden);
                    trigger.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                    chevron?.classList.toggle('rotate-180', isHidden);
                });

                wrapper.addEventListener('click', (event) => {
                    const opt = event.target.closest('[data-os-option]');
                    if (!opt) return;
                    const val = opt.dataset.osOption ?? '';
                    input.value = val;
                    label.textContent = opt.dataset.osOptionLabel || '';
                    wrapper.querySelectorAll('[data-os-option]').forEach((btn) => {
                        const active = btn === opt;
                        btn.className = active
                            ? 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-sm transition bg-orange-500 font-semibold text-white'
                            : 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-sm transition text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300';
                    });
                    closePanel();
                });

                document.addEventListener('click', (event) => {
                    if (!wrapper.contains(event.target)) closePanel();
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') closePanel();
                });
            });

            // Dynamic order form visibility based on Order Type & Payment/Order Status
            const orderTypeSelect = document.getElementById('order_type');
            if (orderTypeSelect) {
                const tableField = document.querySelector('[data-field-name="table_id"]');
                const addressField = document.querySelector('[data-field-name="delivery_address"]');
                const rejectionField = document.querySelector('[data-field-name="rejection_reason"]');
                const paymentStatusSelect = document.getElementById('payment_status');
                const orderStatusSelect = document.getElementById('status');

                const syncOrderFormFields = () => {
                    const type = orderTypeSelect.value;
                    if (tableField) tableField.classList.toggle('hidden', type !== 'dine_in');
                    if (addressField) addressField.classList.toggle('hidden', type !== 'delivery');
                    if (rejectionField) {
                        const isRejectedOrCancelled =
                            paymentStatusSelect?.value === 'rejected_refunded' ||
                            orderStatusSelect?.value === 'cancelled';
                        rejectionField.classList.toggle('hidden', !isRejectedOrCancelled);
                    }
                };

                orderTypeSelect.addEventListener('change', syncOrderFormFields);
                paymentStatusSelect?.addEventListener('change', syncOrderFormFields);
                orderStatusSelect?.addEventListener('change', syncOrderFormFields);
                syncOrderFormFields();
            }
        });
    </script>
@endsection
