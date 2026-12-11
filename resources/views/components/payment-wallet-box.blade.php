@php
    $walletPhone = \App\Models\Setting::paymentWalletPhone();
    $walletAccountName = \App\Models\Setting::paymentWalletAccountName();
@endphp

@if ($walletPhone || $walletAccountName)
    <div class="mt-3 rounded-xl border border-orange-200/80 bg-white/85 p-3 text-xs dark:border-orange-500/25 dark:bg-stone-900/75">
        <p class="font-semibold text-stone-700 dark:text-stone-200">
            Using one phone? Transfer directly via mobile wallet:
        </p>
        <div class="mt-2 space-y-1.5">
            @if ($walletPhone)
                <div class="flex items-center justify-between gap-2 rounded-lg bg-stone-50 px-2.5 py-1.5 dark:bg-stone-800/80">
                    <div class="min-w-0">
                        <span class="text-[10px] font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Phone</span>
                        <p class="font-mono text-sm font-bold text-stone-900 dark:text-white">{{ $walletPhone }}</p>
                    </div>
                    <button
                        type="button"
                        data-copy-wallet="{{ $walletPhone }}"
                        onclick="navigator.clipboard?.writeText(this.dataset.copyWallet).then(() => { const prev = this.textContent; this.textContent = 'Copied!'; setTimeout(() => { this.textContent = prev; }, 1800); })"
                        class="shrink-0 rounded-lg border border-orange-200 bg-orange-50 px-2.5 py-1 text-[11px] font-semibold text-orange-700 transition hover:bg-orange-100 dark:border-orange-500/30 dark:bg-orange-500/15 dark:text-orange-300"
                    >
                        Copy
                    </button>
                </div>
            @endif
            @if ($walletAccountName)
                <div class="flex items-center justify-between gap-2 rounded-lg bg-stone-50 px-2.5 py-1.5 dark:bg-stone-800/80">
                    <div class="min-w-0">
                        <span class="text-[10px] font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Account Name</span>
                        <p class="text-xs font-bold text-stone-900 dark:text-white">{{ $walletAccountName }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endif
