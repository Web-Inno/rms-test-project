@extends('admin.layouts.app')

@section('title', 'Delivery Settings | Admin Panel')
@section('page-title', 'Restaurant Settings')
@section('page-subtitle', 'Enable delivery, configure pricing, and manage deliverable areas')

@section('content')
    <div class="mx-auto w-full max-w-6xl space-y-6">
        @include('admin.settings._nav')

        {{-- Delivery Availability & Pricing --}}
        <section class="admin-glass-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Delivery Availability &amp; Pricing</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Control whether customers can choose Home Delivery and set your flat delivery fee and minimum order.
            </p>

            <form method="POST" action="{{ route('admin.settings.delivery.update') }}" class="mt-5 grid gap-5 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="admin-glass-subcard flex cursor-pointer items-center justify-between gap-4 p-4">
                        <div>
                            <span class="block text-sm font-semibold text-stone-800 dark:text-stone-100">Enable Home Delivery</span>
                            <span class="block text-xs text-stone-500 dark:text-stone-400">
                                Turn off to temporarily pause delivery orders while keeping Dine-In and Counter Pickup open.
                            </span>
                        </div>
                        <input
                            type="checkbox"
                            name="delivery_enabled"
                            value="1"
                            @checked(old('delivery_enabled', $deliveryEnabled))
                            class="h-5 w-5 rounded border-stone-300 text-orange-600 focus:ring-orange-500"
                        >
                    </label>
                </div>

                <div>
                    <label for="delivery_fee" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Flat Delivery Fee (MMK)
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
                        Save Delivery Settings
                    </button>
                </div>
            </form>
        </section>

        {{-- Deliverable Areas --}}
        <section class="admin-glass-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Deliverable Areas</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Add townships, wards, or zones your restaurant delivers to. Customers can only select from active areas.
                    </p>
                </div>
                <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                    {{ $areas->where('is_active', true)->count() }} active / {{ $areas->count() }} total
                </span>
            </div>

            <form method="POST" action="{{ route('admin.settings.delivery.areas.store') }}" class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="new_area_name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        New Area Name (e.g. Township or Ward)
                    </label>
                    <input
                        id="new_area_name"
                        name="name"
                        type="text"
                        maxlength="120"
                        placeholder="e.g. Sanchaung Township"
                        value="{{ old('name') }}"
                        required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                </div>

                <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-stone-200/80 bg-white/60 px-3.5 py-2.5 text-xs font-semibold text-stone-700 dark:border-stone-700 dark:bg-stone-800/60 dark:text-stone-200">
                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-stone-300 text-orange-600 focus:ring-orange-500">
                    <span>Active</span>
                </label>

                <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                    + Add Area
                </button>
            </form>

            <div class="mt-6 space-y-2.5">
                @forelse ($areas as $area)
                    <div class="admin-glass-subcard flex flex-col gap-3 p-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <form method="POST" action="{{ route('admin.settings.delivery.areas.update', $area) }}" class="flex flex-1 flex-wrap items-center gap-2.5">
                            @csrf
                            @method('PATCH')
                            <input
                                type="text"
                                name="name"
                                value="{{ $area->name }}"
                                maxlength="120"
                                required
                                aria-label="Area name for {{ $area->name }}"
                                class="min-w-[180px] flex-1 rounded-xl border border-stone-300/80 bg-white/85 px-3 py-1.5 text-sm font-medium text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-900/75 dark:text-stone-100"
                            >
                            <button type="submit" class="admin-btn-neutral px-3 py-1.5 text-xs">
                                Save Name
                            </button>
                        </form>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $area->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-stone-200/80 text-stone-600 dark:bg-stone-800 dark:text-stone-400' }}">
                                {{ $area->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            <span class="text-xs text-stone-500 dark:text-stone-400">
                                {{ $area->orders_count }} {{ \Illuminate\Support\Str::plural('order', $area->orders_count) }}
                            </span>

                            <form method="POST" action="{{ route('admin.settings.delivery.areas.toggle', $area) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="admin-btn-neutral px-3 py-1.5 text-xs">
                                    {{ $area->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('admin.settings.delivery.areas.destroy', $area) }}"
                                onsubmit="return confirm('{{ $area->orders_count > 0 ? 'This area is used by existing orders, so it will be deactivated instead of deleted. Continue?' : 'Remove this delivery area?' }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="admin-btn-danger px-3 py-1.5 text-xs">
                                    {{ $area->orders_count > 0 ? 'Archive' : 'Remove' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-stone-300 p-6 text-center text-xs text-stone-500 dark:border-stone-700 dark:text-stone-400">
                        No delivery areas configured yet. Add at least one active area above to allow customers to place delivery orders.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
