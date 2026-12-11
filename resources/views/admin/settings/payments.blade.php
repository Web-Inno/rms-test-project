@extends('admin.layouts.app')

@section('title', 'Payments & QR | Admin Panel')
@section('page-title', 'Restaurant Settings')
@section('page-subtitle', 'Manage the MMQR code shown to customers at checkout')

@section('content')
    <div class="mx-auto max-w-4xl">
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
    </div>
@endsection
