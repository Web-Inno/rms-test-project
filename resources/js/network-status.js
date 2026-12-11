/**
 * Global Internet Connection Tracking Alert
 * Monitors browser online/offline state and displays a floating status alert
 * when the connection drops or is restored.
 */
(function () {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    if (window.__restoNetworkTrackerInitialized) {
        return;
    }
    window.__restoNetworkTrackerInitialized = true;

    let wasOffline = !navigator.onLine;
    let hideTimer = null;
    let isChecking = false;
    let alertEl = null;

    function ensureAlertElement() {
        if (alertEl && document.body.contains(alertEl)) {
            return alertEl;
        }

        alertEl = document.createElement('div');
        alertEl.id = 'network-status-alert';
        alertEl.setAttribute('role', 'status');
        alertEl.setAttribute('aria-live', 'polite');
        alertEl.className =
            'pointer-events-none fixed left-1/2 top-4 z-[80] hidden w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-3 opacity-0 transition-all duration-300 ease-out';

        document.body.appendChild(alertEl);
        return alertEl;
    }

    function clearHideTimer() {
        if (hideTimer) {
            window.clearTimeout(hideTimer);
            hideTimer = null;
        }
    }

    function hideAlert() {
        clearHideTimer();
        if (!alertEl) return;

        alertEl.classList.add('opacity-0', '-translate-y-3', 'pointer-events-none');
        alertEl.classList.remove('opacity-100', 'translate-y-0', 'pointer-events-auto');

        window.setTimeout(() => {
            if (alertEl && alertEl.classList.contains('opacity-0')) {
                alertEl.classList.add('hidden');
            }
        }, 300);
    }

    function showAlert(mode, customSubtitle = '') {
        const el = ensureAlertElement();
        clearHideTimer();

        if (mode === 'offline') {
            el.setAttribute('aria-live', 'assertive');
            const subtitle =
                customSubtitle || 'You are offline. Some actions may not work until connection returns.';

            el.innerHTML = `
                <div class="flex items-start gap-3 rounded-2xl border border-rose-300/90 bg-white/95 px-4 py-3 text-stone-900 shadow-2xl shadow-rose-500/15 backdrop-blur-xl dark:border-rose-500/40 dark:bg-stone-900/95 dark:text-stone-100">
                    <div class="relative mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-500/15 text-rose-600 dark:bg-rose-500/20 dark:text-rose-400">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 2l20 20M8.53 16.11a6 6 0 016.95 0M5.06 12.64a11 11 0 015.17-2.42m5.54.36a11 11 0 013.17 2.06M1.42 9a15.91 15.91 0 014.7-2.88m5.76-1.12a16 16 0 0110.7 4M12 20h.01" />
                        </svg>
                        <span class="absolute -right-0.5 -top-0.5 flex h-2.5 w-2.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                            <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-rose-500"></span>
                        </span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-stone-900 dark:text-stone-100">No Internet Connection</p>
                        <p class="mt-0.5 text-xs text-stone-600 dark:text-stone-300">${subtitle}</p>
                        <div class="mt-2.5 flex items-center gap-2">
                            <button type="button" data-network-retry
                                class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500 disabled:cursor-not-allowed disabled:opacity-60">
                                ${isChecking ? 'Checking...' : 'Retry'}
                            </button>
                            <button type="button" data-network-dismiss
                                class="inline-flex items-center rounded-lg px-2 py-1 text-xs font-medium text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus:ring-2 focus:ring-stone-400 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-200">
                                Dismiss
                            </button>
                        </div>
                    </div>
                    <button type="button" data-network-dismiss aria-label="Dismiss offline alert"
                        class="rounded-lg p-1 text-stone-400 transition hover:bg-stone-100 hover:text-stone-700 focus:outline-none focus:ring-2 focus:ring-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-200">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            `;
        } else {
            el.setAttribute('aria-live', 'polite');
            el.innerHTML = `
                <div class="flex items-start gap-3 rounded-2xl border border-emerald-300/90 bg-white/95 px-4 py-3 text-stone-900 shadow-2xl shadow-emerald-500/15 backdrop-blur-xl dark:border-emerald-500/40 dark:bg-stone-900/95 dark:text-stone-100">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-stone-900 dark:text-stone-100">Internet Connection Restored</p>
                        <p class="mt-0.5 text-xs text-stone-600 dark:text-stone-300">You are back online.</p>
                    </div>
                    <button type="button" data-network-dismiss aria-label="Dismiss connection restored alert"
                        class="rounded-lg p-1 text-stone-400 transition hover:bg-stone-100 hover:text-stone-700 focus:outline-none focus:ring-2 focus:ring-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-200">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            `;

            hideTimer = window.setTimeout(hideAlert, 4500);
        }

        el.querySelectorAll('[data-network-dismiss]').forEach((btn) => {
            btn.addEventListener('click', hideAlert);
        });

        const retryBtn = el.querySelector('[data-network-retry]');
        if (retryBtn) {
            retryBtn.disabled = isChecking;
            retryBtn.addEventListener('click', verifyConnection);
        }

        el.classList.remove('hidden');
        window.requestAnimationFrame(() => {
            el.classList.remove('opacity-0', '-translate-y-3', 'pointer-events-none');
            el.classList.add('opacity-100', 'translate-y-0', 'pointer-events-auto');
        });
    }

    function handleOffline() {
        wasOffline = true;
        showAlert('offline');
        window.dispatchEvent(new CustomEvent('network:offline'));
    }

    function handleOnline() {
        if (!wasOffline) {
            return;
        }
        wasOffline = false;
        isChecking = false;
        showAlert('restored');
        window.dispatchEvent(new CustomEvent('network:restored'));
    }

    async function verifyConnection() {
        if (isChecking) return;

        isChecking = true;
        showAlert('offline', 'Checking internet connection...');

        if (!navigator.onLine) {
            isChecking = false;
            showAlert('offline', 'Still offline. Please check your Wi-Fi or mobile data.');
            return;
        }

        const controller = new AbortController();
        const timeoutId = window.setTimeout(() => controller.abort(), 4000);

        try {
            const response = await fetch(`${window.location.origin}/favicon.svg?ping=${Date.now()}`, {
                method: 'HEAD',
                cache: 'no-store',
                signal: controller.signal,
            });
            window.clearTimeout(timeoutId);

            if (response.ok) {
                handleOnline();
                return;
            }
        } catch (error) {
            window.clearTimeout(timeoutId);
        }

        isChecking = false;
        showAlert('offline', 'Still offline. Please check your Wi-Fi or mobile data.');
    }

    function initNetworkTracker() {
        window.addEventListener('offline', handleOffline);
        window.addEventListener('online', handleOnline);

        if (!navigator.onLine) {
            handleOffline();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initNetworkTracker);
    } else {
        initNetworkTracker();
    }
})();
