@extends('admin.layouts.app')

@section('title', 'Payment QR | Admin Panel')
@section('page-title', 'Payment QR Code')
@section('page-subtitle', 'Manage the MMQR code shown to customers at checkout')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        @if (session('success'))
            <p role="status" class="rounded-xl border border-green-200/80 bg-green-50/80 p-3 text-sm text-green-800 backdrop-blur dark:border-green-900/50 dark:bg-green-950/50 dark:text-green-300">
                {{ session('success') }}
            </p>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200/80 bg-red-50/80 p-4 text-sm text-red-800 backdrop-blur dark:border-red-900/50 dark:bg-red-950/50 dark:text-red-300">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-6 md:grid-cols-2">
            <section class="admin-glass-card p-6">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Current MMQR Image</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Customers scan this QR code when paying for orders.</p>

                <div class="mt-4 flex min-h-[260px] items-center justify-center rounded-2xl border border-stone-200/80 bg-white p-4 dark:border-stone-700 dark:bg-stone-900/60">
                    @if ($qrUrl)
                        <img src="{{ $qrUrl }}" alt="Current MMQR Payment Code" class="max-h-64 w-auto rounded-xl object-contain">
                    @else
                        <p class="text-sm text-slate-500 dark:text-slate-400">No payment QR image uploaded yet.</p>
                    @endif
                </div>

                @if ($qrPath)
                    <p class="mt-3 truncate text-xs text-slate-500 dark:text-slate-400">
                        Stored at: <code class="rounded bg-slate-100 px-1.5 py-0.5 dark:bg-slate-800">{{ $qrPath }}</code>
                    </p>
                @endif
            </section>

            <section class="admin-glass-card p-6">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Update MMQR Image</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Upload a new PNG, JPG, or WEBP QR code image (max 4 MB).</p>

                <form method="POST" action="{{ route('admin.payment-qr.update') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label for="qr_image" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                            New QR Code Image
                        </label>
                        <input
                            id="qr_image"
                            name="qr_image"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            required
                            class="block w-full rounded-xl border border-stone-300/80 bg-white/75 px-3 py-2.5 text-sm text-stone-800 file:mr-3 file:rounded-lg file:border-0 file:bg-orange-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-orange-700 hover:file:bg-orange-200 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                        >
                    </div>

                    <button type="submit" class="admin-btn-primary w-full justify-center py-2.5 text-sm">
                        Upload &amp; Update QR
                    </button>
                </form>
            </section>
        </div>

        <section class="admin-glass-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Store Hours &amp; Delivery Settings</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Control whether customers can place online orders and configure delivery pricing.</p>

            <form method="POST" action="{{ route('admin.store-settings.update') }}" class="mt-5 grid gap-5 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="admin-glass-subcard flex cursor-pointer items-center justify-between gap-4 p-4">
                        <div>
                            <span class="block text-sm font-semibold text-stone-800 dark:text-stone-100">Restaurant Open for Orders</span>
                            <span class="block text-xs text-stone-500 dark:text-stone-400">Turn off when closed or kitchen is paused so customers cannot pay for new orders.</span>
                        </div>
                        <input
                            type="checkbox"
                            name="store_is_open"
                            value="1"
                            @checked($storeIsOpen)
                            class="h-5 w-5 rounded border-stone-300 text-orange-600 focus:ring-orange-500"
                        >
                    </label>
                </div>

                <div>
                    <label for="delivery_fee" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Delivery Fee ($)
                    </label>
                    <input
                        id="delivery_fee"
                        name="delivery_fee"
                        type="number"
                        step="0.01"
                        min="0"
                        value="{{ old('delivery_fee', number_format($deliveryFee, 2, '.', '')) }}"
                        required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                </div>

                <div>
                    <label for="min_delivery_order" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Minimum Delivery Order ($)
                    </label>
                    <input
                        id="min_delivery_order"
                        name="min_delivery_order"
                        type="number"
                        step="0.01"
                        min="0"
                        value="{{ old('min_delivery_order', number_format($minDeliveryOrder, 2, '.', '')) }}"
                        required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                </div>

                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                        Save Store &amp; Delivery Settings
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
