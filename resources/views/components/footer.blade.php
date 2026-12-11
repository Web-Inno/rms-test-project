@php
    $siteName = \App\Models\Setting::siteName();
    $siteLogoUrl = \App\Models\Setting::siteLogoUrl();
    $contactPhone = \App\Models\Setting::contactPhone();
    $contactAddress = \App\Models\Setting::contactAddress();
    $contactEmail = \App\Models\Setting::contactEmail();
@endphp
<footer class="mt-12 border-t border-orange-200/60 bg-white/75 backdrop-blur-xl transition-colors dark:border-orange-500/20 dark:bg-stone-900/75">
    <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-6 text-sm text-stone-500 dark:text-stone-400 sm:flex-row sm:px-6 lg:px-8">
        <div class="flex items-center gap-2">
            @if ($siteLogoUrl)
                <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }} logo" class="h-6 w-6 rounded-md object-cover">
            @else
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-orange-500 text-xs font-bold text-white">{{ strtoupper(substr($siteName, 0, 1)) }}</span>
            @endif
            <span class="font-semibold text-stone-800 dark:text-stone-100">{{ $siteName }}</span>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs">
            @if ($contactPhone)
                <span>{{ $contactPhone }}</span>
            @endif
            @if ($contactEmail)
                <span>{{ $contactEmail }}</span>
            @endif
            @if ($contactAddress)
                <span>{{ $contactAddress }}</span>
            @endif
            <span>&copy; {{ date('Y') }} {{ $siteName }}. Freshly prepared daily.</span>
        </div>
    </div>
</footer>
