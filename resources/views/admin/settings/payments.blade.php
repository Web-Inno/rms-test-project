@extends('admin.layouts.app')

@section('title', 'Payments & QR | Admin Panel')
@section('page-title', 'Restaurant Settings')
@section('page-subtitle', 'Manage the MMQR code shown to customers at checkout')

@section('content')
    <div class="w-full">
        @include('admin.settings._nav')

        <div class="grid gap-6 md:grid-cols-2">
            <section class="admin-glass-card p-6">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Payment QR Code</h2>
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

        <section class="admin-glass-card mt-6 p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Mobile Wallet Transfer Details (For Single-Phone Customers)</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Customers browsing on one phone cannot scan the QR code on their own screen. Provide your wallet phone number and account name so they can transfer directly.
            </p>

            <form method="POST" action="{{ route('admin.settings.payments.wallet.update') }}" class="mt-5 grid gap-5 sm:grid-cols-2">
                @csrf
                <div>
                    <label for="payment_wallet_phone" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Wallet Phone Number
                    </label>
                    <input
                        id="payment_wallet_phone"
                        name="payment_wallet_phone"
                        type="text"
                        maxlength="40"
                        placeholder="e.g. 09-123456789"
                        value="{{ old('payment_wallet_phone', $walletPhone) }}"
                        class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                    >
                </div>

                <div>
                    <label for="payment_wallet_account_name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Wallet Account Name
                    </label>
                    <input
                        id="payment_wallet_account_name"
                        name="payment_wallet_account_name"
                        type="text"
                        maxlength="120"
                        placeholder="e.g. RestoMenu / Daw Mya Mya"
                        value="{{ old('payment_wallet_account_name', $walletAccountName) }}"
                        class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                    >
                </div>

                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                        Save Wallet Details
                    </button>
                </div>
            </form>
        </section>

        <section class="admin-glass-card mt-6 p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Order Tax (Exclusive)</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Configure an exclusive percentage tax applied to discounted food plus delivery fee. Leave disabled or at 0% until your restaurant is ready to collect tax.
            </p>

            <form method="POST" action="{{ route('admin.settings.payments.tax.update') }}" class="mt-5 grid gap-5 sm:grid-cols-2">
                @csrf
                <div class="flex items-center justify-between rounded-xl border border-stone-200/80 bg-white/60 px-4 py-3 dark:border-stone-700 dark:bg-stone-800/50">
                    <div>
                        <label for="tax_enabled" class="text-sm font-semibold text-stone-900 dark:text-white">Enable Order Tax</label>
                        <p class="text-xs text-stone-500 dark:text-stone-400">Applies exclusive tax on new orders.</p>
                    </div>
                    <input
                        id="tax_enabled"
                        name="tax_enabled"
                        type="checkbox"
                        value="1"
                        @checked(old('tax_enabled', $taxEnabled))
                        class="h-5 w-5 rounded border-stone-300 text-orange-500 focus:ring-orange-500"
                    >
                </div>

                <div>
                    <label for="tax_rate" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Tax Rate (%)
                    </label>
                    <input
                        id="tax_rate"
                        name="tax_rate"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        required
                        value="{{ old('tax_rate', number_format((float) $taxRate, 2, '.', '')) }}"
                        class="w-full rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                    >
                </div>

                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                        Save Tax Settings
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
