@extends('admin.layouts.app')

@section('title', 'Store Operations | Admin Panel')
@section('page-title', 'Restaurant Settings')
@section('page-subtitle', 'Control store ordering status, delivery fee, and minimum delivery order')

@section('content')
    <div class="mx-auto w-full max-w-6xl">
        @include('admin.settings._nav')

        <section class="admin-glass-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Store Hours &amp; Delivery Settings</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Control whether customers can place online orders and configure delivery pricing.</p>

            <form method="POST" action="{{ route('admin.store-settings.update') }}" class="mt-5 grid gap-5 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="admin-glass-subcard flex cursor-pointer items-center justify-between gap-4 p-4">
                        <div>
                            <span class="block text-sm font-semibold text-stone-800 dark:text-stone-100">Restaurant Open for Orders</span>
                            <span class="block text-xs text-stone-500 dark:text-stone-400">Turn off when closed or kitchen is paused so customers cannot submit new orders.</span>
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
                        Delivery Fee (MMK)
                    </label>
                    <input
                        id="delivery_fee"
                        name="delivery_fee"
                        type="number"
                        step="1"
                        min="0"
                        value="{{ old('delivery_fee', number_format($deliveryFee, 0, '.', '')) }}"
                        required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                </div>

                <div>
                    <label for="min_delivery_order" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Minimum Delivery Order (MMK)
                    </label>
                    <input
                        id="min_delivery_order"
                        name="min_delivery_order"
                        type="number"
                        step="1"
                        min="0"
                        value="{{ old('min_delivery_order', number_format($minDeliveryOrder, 0, '.', '')) }}"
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
