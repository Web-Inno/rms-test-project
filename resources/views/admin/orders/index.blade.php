@extends('admin.layouts.app')

@section('title', 'Orders | Admin Panel')
@section('page-title', 'Order')
@section('page-subtitle', '28 orders found')

@section('content')


<!-- Order Content -->
<div class="space-y-6">

    <!-- Filters and Date Range -->
    <div class="flex flex-col justify-between gap-5 xl:flex-row xl:items-center">

        <!-- Status Tabs -->
        <div class="flex items-center gap-6 pb-3 overflow-x-auto border-b border-slate-100">

            <button class="pb-3 font-semibold text-blue-700 border-b-2 border-blue-600 shrink-0">
                All orders
            </button>

            <button class="pb-3 transition shrink-0 text-slate-400 hover:text-blue-600">
                Dispatch
            </button>

            <button class="pb-3 transition shrink-0 text-slate-400 hover:text-blue-600">
                Pending
            </button>

            <button class="pb-3 transition shrink-0 text-slate-400 hover:text-blue-600">
                Completed
            </button>

        </div>

        <!-- Date Range -->
        <div class="flex flex-wrap items-center gap-3">

            <label class="flex items-center gap-2 px-3 py-2 text-sm border rounded-xl border-slate-200 bg-slate-50 text-slate-600">

                <svg class="w-4 h-4" fill="none"
                     stroke="currentColor" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="17"
                          rx="2" stroke-width="1.7"/>
                    <path stroke-width="1.7" d="M16 2v4M8 2v4M3 10h18"/>
                </svg>

                <input type="date" value="2020-07-31"
                       class="w-[125px] border-0 bg-transparent
                              p-0 text-xs outline-none
                              focus:ring-0">
            </label>

            <span class="text-sm text-slate-400">To</span>

            <label class="flex items-center gap-2 px-3 py-2 text-sm border rounded-xl border-slate-200 bg-slate-50 text-slate-600">

                <svg class="w-4 h-4" fill="none"
                     stroke="currentColor" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="17"
                          rx="2" stroke-width="1.7"/>
                    <path stroke-width="1.7" d="M16 2v4M8 2v4M3 10h18"/>
                </svg>

                <input type="date" value="2020-08-03"
                       class="w-[125px] border-0 bg-transparent
                              p-0 text-xs outline-none
                              focus:ring-0">
            </label>

        </div>

    </div>

    
    <!-- Order Table -->
    <div class="overflow-hidden rounded-2xl">

        <div class="overflow-x-auto">

            <table class="w-full min-w-[950px] border-separate
                          border-spacing-y-3 text-left">

                <!-- Table Header -->
                <thead>
                    <tr class="text-xs font-semibold tracking-wide uppercase bg-slate-50 text-slate-500">

                        <th class="px-5 py-4 rounded-l-xl">
                            ID
                        </th>

                        <th class="px-4 py-4">
                            Name
                        </th>

                        <th class="px-4 py-4">
                            Address
                        </th>

                        <th class="px-4 py-4">
                            Date ↓
                        </th>

                        <th class="px-4 py-4">
                            Price ↑
                        </th>

                        <th class="px-4 py-4">
                            Status
                        </th>

                        <th class="px-4 py-4 text-center rounded-r-xl">
                            Action
                        </th>

                    </tr>
                </thead>

                <!-- Table Body -->
                <tbody>

                    @foreach ($orders as $order)

                        @php
                            $isSelected = $order['id'] === '2633';

                            $statusStyle = match ($order['status']) {
                                'Pending' => 'bg-red-50 text-red-500',
                                'Dispatch' => 'bg-emerald-50 text-emerald-600',
                                'Completed' => 'bg-slate-100 text-slate-500',
                                default => 'bg-gray-100 text-gray-500',
                            };

                            $dotStyle = match ($order['status']) {
                                'Pending' => 'bg-red-500',
                                'Dispatch' => 'bg-emerald-500',
                                'Completed' => 'bg-slate-400',
                                default => 'bg-gray-400',
                            };
                        @endphp

                        <tr class="{{ $isSelected
                            ? 'bg-[#0645f5] text-white shadow-lg shadow-blue-200'
                            : 'bg-white text-slate-700 shadow-sm hover:bg-blue-50/50' }}
                            transition duration-200">

                            <!-- ID -->
                            <td class="px-5 py-5 text-sm font-semibold rounded-l-xl">
                                #{{ $order['id'] }}
                            </td>

                            <!-- Customer -->
                            <td class="px-4 py-5">
                                <div class="flex items-center gap-3">

                                    <div class="flex h-9 w-9 shrink-0
                                                items-center justify-center
                                                rounded-full text-xs
                                                font-bold
                                                {{ $order['color'] }}">
                                        {{ $order['avatar'] }}
                                    </div>

                                    <span class="text-sm font-medium whitespace-nowrap">
                                        {{ $order['name'] }}
                                    </span>

                                </div>
                            </td>

                            <!-- Address -->
                            <td class="px-4 py-5 text-sm">
                                <span class="whitespace-nowrap">
                                    {{ $order['address'] }}
                                </span>
                            </td>

                            <!-- Date -->
                            <td class="px-4 py-5 text-sm whitespace-nowrap">
                                {{ $order['date'] }}
                            </td>

                            <!-- Price -->
                            <td class="px-4 py-5 text-sm font-semibold whitespace-nowrap">
                                {{ $order['price'] }}
                            </td>

                            Status
                            <td class="px-4 py-5">

                                <span class="inline-flex items-center gap-2
                                             whitespace-nowrap rounded-full
                                             px-3 py-1.5 text-xs font-medium
                                             {{ $isSelected
                                                ? 'bg-blue-500/60 text-white'
                                                : $statusStyle }}">

                                    <span class="h-2 w-2 rounded-full
                                        {{ $isSelected ? 'bg-emerald-400' : $dotStyle }}">
                                    </span>

                                    {{ $order['status'] }}

                                </span>

                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-5 rounded-r-xl">

                                <div class="flex items-center justify-center gap-3">

                                    <button type="button"
                                            class="rounded-lg p-2 transition
                                            {{ $isSelected
                                                ? 'bg-blue-500 text-white hover:bg-blue-400'
                                                : 'bg-slate-50 text-slate-600 hover:bg-slate-200' }}">

                                        <svg class="w-4 h-4" fill="none"
                                             stroke="currentColor"
                                             viewBox="0 0 24 24">
                                            <circle cx="12" cy="12" r="3"
                                                    stroke-width="2"/>
                                            <path stroke-width="2"
                                                  stroke-linecap="round"
                                                  d="M19.4 15a1.7 1.7 0 00.3 1.9l.1.1-1.8 3.1-.2-.1a1.7 1.7 0 00-1.8.4l-.1.1h-3.6l-.1-.2a1.7 1.7 0 00-1.8-.4l-.2.1-3.1-1.8.1-.2a1.7 1.7 0 00-.4-1.8l-.1-.1v-3.6l.2-.1a1.7 1.7 0 00.4-1.8l-.1-.2 1.8-3.1.2.1a1.7 1.7 0 001.8-.4l.1-.1h3.6l.1.2a1.7 1.7 0 001.8.4l.2-.1 3.1 1.8-.1.2a1.7 1.7 0 00.4 1.8l.1.1z"/>
                                        </svg>

                                    </button>

                                    <button type="button"
                                            class="rounded-lg p-2 transition
                                            {{ $isSelected
                                                ? 'bg-blue-500 text-white hover:bg-blue-400'
                                                : 'bg-slate-50 text-slate-600 hover:bg-slate-200' }}">

                                        <svg class="w-4 h-4" fill="none"
                                             stroke="currentColor"
                                             viewBox="0 0 24 24">
                                            <path stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  stroke-width="2"
                                                  d="m7 10 5 5 5-5"/>
                                        </svg>

                                    </button>

                                </div>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    </div>

    <!-- Table Footer -->
    <div class="flex flex-col items-center justify-between gap-4 sm:flex-row">

        <p class="text-xs text-slate-500">
            Showing 06–12 of 28
        </p>

        <!-- Pagination UI -->
        <div class="flex items-center gap-2 text-sm">

            <button class="p-2 rounded-lg text-slate-500 hover:bg-slate-100">
                ‹
            </button>

            <button class="rounded-lg px-2.5 py-1 text-slate-400">
                1
            </button>

            <button class="rounded-lg bg-blue-50 px-2.5 py-1
                           font-semibold text-blue-600">
                2
            </button>

            <button class="rounded-lg px-2.5 py-1 text-slate-400">
                3
            </button>

            <button class="rounded-lg px-2.5 py-1 text-slate-400">
                4
            </button>

            <button class="rounded-lg px-2.5 py-1 text-slate-400">
                5
            </button>

            <button class="p-2 rounded-lg text-slate-500 hover:bg-slate-100">
                ›
            </button>

        </div>

    </div>

</div>

<script>
    window.rmSubscribeAdminReload?.([
        { type: 'private', channel: 'admin.orders', events: ['.order.updated', '.order.created'] },
    ]);
</script>

@endsection
