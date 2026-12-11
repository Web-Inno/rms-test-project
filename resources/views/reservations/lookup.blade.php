<x-menu-layout :title="'Find Reservation · ' . \App\Models\Setting::siteName()">
    <main class="mx-auto w-full max-w-lg px-4 py-10 sm:px-6">
        <div class="mb-4 flex items-center justify-between gap-2">
            <a href="{{ route('home') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-700 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300">
                &larr; Back to Menu
            </a>
            <a href="{{ route('reservations.create') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-700 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300">
                Reserve a Table
            </a>
        </div>

        <section class="client-glass-card p-6 space-y-5">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-stone-900 dark:text-white">Find Your Reservation</h1>
                <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                    Enter your booking reference and phone number to view your status or confirmation QR.
                </p>
            </div>

            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700 dark:border-red-900/50 dark:bg-red-950/50 dark:text-red-300">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('reservations.lookup.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="lookup-ref" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                        Booking Reference
                    </label>
                    <input
                        id="lookup-ref"
                        name="booking_reference"
                        type="text"
                        value="{{ old('booking_reference') }}"
                        required
                        placeholder="e.g. RES-AB12CD"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm uppercase text-stone-900 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100"
                    >
                </div>
                <div>
                    <label for="lookup-phone" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                        Phone Number
                    </label>
                    <input
                        id="lookup-phone"
                        name="customer_phone"
                        type="tel"
                        value="{{ old('customer_phone') }}"
                        required
                        placeholder="e.g. 09-XXXXXXXXX"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100"
                    >
                </div>

                <button type="submit" class="w-full rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600">
                    View Reservation
                </button>
            </form>
        </section>
    </main>
</x-menu-layout>
