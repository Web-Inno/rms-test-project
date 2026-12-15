<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen UI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body{
            background: #554023;  /* fallback for old browsers */
            background: -webkit-linear-gradient(to right, #ee7642, #554023);  /* Chrome 10-25, Safari 5.1-6 */
            background: linear-gradient(to right, #a04834, #3a2c18); /* W3C, IE 10+/ Edge, Firefox 16+, Chrome 26+, Opera 12+, Safari 7+ */

        }

        select, ::picker(select) {
            appearance: base-select;
        }

        ::picker(select){
            background: #ee7642;
            border: none;
            color: black;
            padding: 5px;
            border-radius: 4px;
        }

        select option:hover{
            color: white;
            background:rgba(20,20,20,0.5);
            border-radius: 5px;
        }

        @keyframes kitchenCardEnter {
            from {
                opacity: 0;
                transform: translateY(14px) scale(0.97);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .kitchen-card-enter {
            animation: kitchenCardEnter 380ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .kitchen-card-leave {
            pointer-events: none;
            transition: opacity 260ms ease, transform 260ms cubic-bezier(0.4, 0, 1, 1);
            opacity: 0;
            transform: scale(0.94);
        }

        @media (prefers-reduced-motion: reduce) {
            .kitchen-card-enter,
            .kitchen-card-leave {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>
<body>

     <nav class="flex justify-center items-center px-4 pt-4">
        <div class="flex w-full max-w-5xl flex-wrap items-center gap-3 bg-[rgba(20,20,20,0.65)] backdrop-blur-3xl px-4 py-2.5 rounded-3xl border border-amber-600/80 shadow-lg">
            <a href="{{ route('admin.home') }}" class="flex items-center gap-2 shrink-0">
                <h3 class="text-white text-xl sm:text-2xl font-extrabold font-sans cursor-pointer">RestoMenu</h3>
                <span class="hidden sm:inline-flex items-center rounded-full bg-amber-500/20 border border-amber-500/40 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-amber-200">Kitchen Monitor</span>
            </a>

            <div class="flex items-center gap-2 text-xs font-medium text-white/85">
                <span id="kitchen-live-pill" class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-black/30 px-2.5 py-1">
                    <span id="kitchen-live-dot" class="h-2 w-2 rounded-full bg-amber-400"></span>
                    <span id="kitchen-live-text">Syncing</span>
                </span>
                <span id="kitchen-clock" class="hidden sm:inline-flex items-center rounded-full border border-white/15 bg-black/30 px-2.5 py-1 font-mono text-white/90">--:--</span>
            </div>

            <div class="ml-auto flex items-center gap-2">
                <button type="button" id="kitchen-project-btn"
                    title="Project to external monitor (or fullscreen)"
                    class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/60 bg-amber-600/25 px-3 py-1.5 text-xs font-semibold text-amber-100 transition hover:bg-amber-600/45 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <svg class="h-4 w-4 text-[#ee7642]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h14a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 20h8M12 16v4" />
                    </svg>
                    <span class="hidden md:inline">Project to Monitor</span>
                </button>

                <button type="button" id="kitchen-sound-toggle"
                    data-fetch-url="{{ route('admin.notifications.index') }}"
                    aria-label="Mute sound alerts" aria-pressed="true" title="Sound on"
                    class="relative inline-flex h-9 w-9 items-center justify-center rounded-full text-[#ee7642] transition hover:bg-[#222] active:bg-[#111] focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <svg id="kitchen-sound-on-icon" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0h6z" />
                    </svg>
                    <svg id="kitchen-sound-off-icon" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0h6z" />
                        <path stroke-linecap="round" d="M3 3l18 18" />
                    </svg>
                </button>

                <button type="button" onclick="toggleFullScreen()" title="Toggle fullscreen" aria-label="Toggle fullscreen" class="shrink-0 hover:bg-[#222] active:bg-[#111] rounded-full p-1 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-7 text-[#ee7642]" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                    </svg>
                </button>
            </div>

        </div>
     </nav>

    <!-- Monitor projection, fullscreen, wake lock, and live clock -->
     <script>
        function unlockKitchenAudio() {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                if (!window.__kitchenAudioCtx || window.__kitchenAudioCtx.state === 'closed') {
                    window.__kitchenAudioCtx = new Ctx();
                }
                if (window.__kitchenAudioCtx.state === 'suspended') {
                    window.__kitchenAudioCtx.resume().catch(() => {});
                }
            } catch (error) {}
        }

        function toggleFullScreen() {
            unlockKitchenAudio();
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch((err) => {
                    console.warn('Fullscreen request failed:', err?.message || err);
                });
            } else if (document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
        }

        (() => {
            const clockEl = document.getElementById('kitchen-clock');
            const projectBtn = document.getElementById('kitchen-project-btn');
            let wakeLock = null;

            const updateClock = () => {
                if (!clockEl) return;
                clockEl.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            };
            updateClock();
            window.setInterval(updateClock, 15000);

            const requestWakeLock = async () => {
                if (!('wakeLock' in navigator) || document.visibilityState !== 'visible') return;
                try {
                    wakeLock = await navigator.wakeLock.request('screen');
                } catch (err) {
                    // Wake Lock may be unavailable on non-HTTPS or unsupported browsers.
                }
            };
            requestWakeLock();
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    requestWakeLock();
                }
            });

            if (projectBtn) {
                projectBtn.addEventListener('click', async () => {
                    unlockKitchenAudio();
                    await requestWakeLock();

                    if (typeof window.getScreenDetails === 'function') {
                        try {
                            const details = await window.getScreenDetails();
                            const external = details.screens.find((s) => s !== details.currentScreen) || details.currentScreen;
                            if (external && external !== details.currentScreen) {
                                const features = `popup=yes,left=${external.availLeft},top=${external.availTop},width=${external.availWidth},height=${external.availHeight}`;
                                const url = new URL(window.location.href);
                                url.searchParams.set('projected', '1');
                                const win = window.open(url.toString(), 'restoKitchenMonitor', features);
                                if (win) {
                                    win.focus();
                                    return;
                                }
                            }
                        } catch (err) {
                            // Permission denied or unsupported; fall back to fullscreen on current display.
                        }
                    }

                    toggleFullScreen();
                });
            }

            document.addEventListener('pointerdown', unlockKitchenAudio, { once: true });
            document.addEventListener('keydown', unlockKitchenAudio, { once: true });

            if (new URLSearchParams(window.location.search).get('projected') === '1' && !document.fullscreenElement) {
                document.documentElement.requestFullscreen?.().catch(() => {});
            }
        })();
     </script>


    <section id="kitchen-orders" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-4 px-4 sm:px-6 pb-8 pt-6" aria-live="polite">
        @php
            $typeLabels = ['dine_in' => 'Dine-in', 'delivery' => 'Home Delivery', 'pickup' => 'Counter Pickup'];
            $statusLabels = ['pending' => 'Queued', 'in_progress' => 'Preparing'];
        @endphp

        @forelse ($orders as $order)
            @php
                $rawTableName = trim((string) ($order->table?->name ?? ''));
                $tableLabel = $rawTableName !== ''
                    ? (preg_match('/^table\b/i', $rawTableName) ? $rawTableName : "Table {$rawTableName}")
                    : null;
                $headline = $tableLabel
                    ?? (filled($order->customer_name) ? $order->customer_name : null)
                    ?? $order->order_number;
                $subline = '#' . $order->order_number
                    . ($tableLabel && filled($order->customer_name) ? ' · ' . $order->customer_name : '');
                $minutes = (int) $order->created_at?->diffInMinutes(now());
                $urgencyHeader = $minutes >= 25 ? 'bg-red-700' : ($minutes >= 15 ? 'bg-amber-600' : 'bg-amber-700');
                $urgencyBorder = $minutes >= 25 ? 'border-red-500' : 'border-amber-600';
            @endphp

            <article
                data-order-card
                data-order-id="{{ $order->id }}"
                data-created-at="{{ $order->created_at?->timestamp ?? 0 }}"
                class="flex w-full flex-col text-white bg-[rgba(20,20,20,0.62)] backdrop-blur-2xl h-full rounded-2xl p-0 border {{ $urgencyBorder }} hover:shadow-[0px_3px_20px_#ee7642] transition duration-300"
            >
                <div data-card-header class="{{ $urgencyHeader }} rounded-t-2xl px-3.5 py-2.5 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="text-white font-sans font-bold text-base truncate">{{ $headline }}</h2>
                        <p class="text-[11px] font-mono text-white/85 truncate">{{ $subline }}</p>
                    </div>
                    <span data-elapsed-badge class="shrink-0 text-white text-xs font-semibold border border-white/80 bg-black/20 py-0.5 px-2.5 rounded-2xl">{{ $minutes }} min</span>
                </div>

                <div class="text-white px-4 py-4 space-y-3 flex-1">
                    @if (filled($order->notes))
                        <div class="rounded-xl border border-amber-400/50 bg-amber-500/15 px-3 py-2 text-xs text-amber-100">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-amber-300">Customer Special Instructions</span>
                            <p class="mt-0.5 whitespace-pre-line font-medium leading-snug">{{ $order->notes }}</p>
                        </div>
                    @endif

                    <div class="space-y-1.5 text-sm">
                        @foreach ($order->items as $item)
                            <div>
                                <p class="font-medium leading-snug">{{ $loop->iteration }}. {{ $item->quantity }}&times; {{ $item->menu?->name ?? 'Removed item' }}</p>
                                @if (filled($item->notes))
                                    <p class="pl-4 text-xs text-amber-200">&mdash; {{ $item->notes }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-amber-800/80 border-t border-amber-600/40 mt-auto px-3.5 py-2 rounded-b-2xl flex items-center justify-between text-xs font-semibold text-white">
                    <span>{{ $typeLabels[$order->order_type] ?? ucfirst(str_replace('_', ' ', (string) $order->order_type)) }}</span>
                    <span class="rounded-full bg-black/25 px-2 py-0.5 text-[11px] text-amber-100">{{ $statusLabels[$order->status] ?? ucfirst(str_replace('_', ' ', (string) $order->status)) }}</span>
                </div>
            </article>
        @empty
            <div class="col-span-full py-16 text-center text-white/70">
                No orders waiting in the kitchen right now.
            </div>
        @endforelse
    </section>

    <!-- Live board: re-render on order broadcasts, with a periodic fallback. -->
    <script>
        (() => {
            const board = document.getElementById('kitchen-orders');
            if (!board) return;

            const liveDot = document.getElementById('kitchen-live-dot');
            const liveText = document.getElementById('kitchen-live-text');

            const setLiveStatus = (text, colorClass) => {
                if (liveText) liveText.textContent = text;
                if (liveDot) liveDot.className = `h-2 w-2 rounded-full ${colorClass}`;
            };

            const updateElapsedBadges = () => {
                const nowSec = Math.floor(Date.now() / 1000);
                board.querySelectorAll('[data-order-card]').forEach((card) => {
                    const created = Number(card.dataset.createdAt || 0);
                    if (!created) return;
                    const mins = Math.max(0, Math.floor((nowSec - created) / 60));
                    const badge = card.querySelector('[data-elapsed-badge]');
                    if (badge) badge.textContent = `${mins} min`;

                    const header = card.querySelector('[data-card-header]');
                    if (header) {
                        header.classList.remove('bg-red-700', 'bg-amber-600', 'bg-amber-700');
                        header.classList.add(mins >= 25 ? 'bg-red-700' : (mins >= 15 ? 'bg-amber-600' : 'bg-amber-700'));
                    }
                    card.classList.toggle('border-red-500', mins >= 25);
                    card.classList.toggle('border-amber-600', mins < 25);
                });
            };

            window.setInterval(updateElapsedBadges, 30000);

            let refreshTimer = null;
            let inFlight = false;

            const prefersReducedMotion = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

            function patchBoardSmoothly(freshBoard) {
                const existingCards = Array.from(board.querySelectorAll('[data-order-id]'));
                const freshCards = Array.from(freshBoard.querySelectorAll('[data-order-id]'));

                if (prefersReducedMotion() || existingCards.length === 0 || freshCards.length === 0) {
                    const prevIds = new Set(existingCards.map((c) => c.dataset.orderId));
                    const enteredCount = freshCards.filter((c) => !prevIds.has(c.dataset.orderId)).length;
                    board.replaceChildren(...freshBoard.childNodes);
                    if (!prefersReducedMotion()) {
                        board.querySelectorAll('[data-order-id]').forEach((card) => {
                            card.classList.add('kitchen-card-enter');
                        });
                    }
                    if (enteredCount > 0) {
                        document.dispatchEvent(new CustomEvent('kitchen:orders:entered', { detail: { count: enteredCount } }));
                    }
                    return;
                }

                // 1. Capture current positions (FLIP: First)
                const firstRects = new Map();
                existingCards.forEach((card) => {
                    firstRects.set(card.dataset.orderId, card.getBoundingClientRect());
                });

                const existingById = new Map(existingCards.map((c) => [c.dataset.orderId, c]));
                const freshIds = new Set(freshCards.map((c) => c.dataset.orderId));

                // 2. Float departing cards at their current coordinates so surviving cards can glide smoothly
                existingCards.forEach((card) => {
                    if (freshIds.has(card.dataset.orderId)) return;
                    const rect = firstRects.get(card.dataset.orderId);
                    if (!rect) return;
                    const ghost = card.cloneNode(true);
                    ghost.removeAttribute('data-order-id');
                    ghost.removeAttribute('data-order-card');
                    ghost.style.position = 'fixed';
                    ghost.style.left = `${rect.left}px`;
                    ghost.style.top = `${rect.top}px`;
                    ghost.style.width = `${rect.width}px`;
                    ghost.style.height = `${rect.height}px`;
                    ghost.style.margin = '0';
                    ghost.style.zIndex = '20';
                    document.body.appendChild(ghost);
                    window.requestAnimationFrame(() => {
                        ghost.classList.add('kitchen-card-leave');
                    });
                    window.setTimeout(() => ghost.remove(), 280);
                });

                // 3. Reconcile DOM in exact new order, reusing surviving card nodes
                const nextNodes = [];
                const newlyAdded = [];
                freshCards.forEach((freshCard) => {
                    const id = freshCard.dataset.orderId;
                    const existing = existingById.get(id);
                    if (existing) {
                        existing.className = freshCard.className;
                        existing.dataset.createdAt = freshCard.dataset.createdAt || existing.dataset.createdAt;
                        existing.innerHTML = freshCard.innerHTML;
                        nextNodes.push(existing);
                    } else {
                        freshCard.classList.add('kitchen-card-enter');
                        nextNodes.push(freshCard);
                        newlyAdded.push(freshCard);
                    }
                });

                board.replaceChildren(...nextNodes);

                // 4. Invert & Play for surviving cards that moved (FLIP: Last -> Invert -> Play)
                nextNodes.forEach((card) => {
                    const prev = firstRects.get(card.dataset.orderId);
                    if (!prev) return;
                    const next = card.getBoundingClientRect();
                    const dx = prev.left - next.left;
                    const dy = prev.top - next.top;
                    if (Math.abs(dx) < 1 && Math.abs(dy) < 1) return;

                    card.style.transition = 'none';
                    card.style.transform = `translate(${dx}px, ${dy}px)`;
                    card.getBoundingClientRect(); // force reflow
                    card.style.transition = 'transform 380ms cubic-bezier(0.22, 1, 0.36, 1)';
                    card.style.transform = 'translate(0, 0)';

                    window.setTimeout(() => {
                        card.style.transition = '';
                        card.style.transform = '';
                    }, 400);
                });

                newlyAdded.forEach((card) => {
                    window.setTimeout(() => card.classList.remove('kitchen-card-enter'), 400);
                });

                if (newlyAdded.length > 0) {
                    document.dispatchEvent(new CustomEvent('kitchen:orders:entered', { detail: { count: newlyAdded.length } }));
                }
            }

            async function refreshBoard() {
                if (inFlight) return;
                inFlight = true;

                try {
                    const response = await fetch(window.location.href, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                        cache: 'no-store',
                    });
                    if (!response.ok) return;

                    const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const fresh = doc.getElementById('kitchen-orders');
                    if (fresh) {
                        patchBoardSmoothly(fresh);
                        updateElapsedBadges();
                    }
                } catch (error) {
                    // A failed refresh is non-fatal; the next broadcast or poll retries.
                } finally {
                    inFlight = false;
                }
            }

            function scheduleRefresh() {
                window.clearTimeout(refreshTimer);
                refreshTimer = window.setTimeout(refreshBoard, 250);
            }

            function handleOrderEvent(payload) {
                scheduleRefresh();
                document.dispatchEvent(new CustomEvent('kitchen:orders:changed', { detail: payload }));
            }

            let pollTimer = null;

            function startPolling(intervalMs) {
                if (pollTimer) window.clearInterval(pollTimer);
                pollTimer = window.setInterval(refreshBoard, intervalMs);
            }

            // app.js is a deferred module, so Echo may not exist until DOMContentLoaded.
            function connectRealtime() {
                if (!window.Echo) {
                    setLiveStatus('Polling (10s)', 'bg-amber-400');
                    startPolling(10000);
                    return;
                }

                window.Echo.private('admin.orders')
                    .listen('.order.created', handleOrderEvent)
                    .listen('.order.updated', handleOrderEvent);

                const connection = window.Echo.connector?.pusher?.connection;
                if (connection) {
                    if (connection.state === 'connected') {
                        setLiveStatus('Live', 'bg-emerald-400');
                    }
                    connection.bind('connected', () => {
                        setLiveStatus('Live', 'bg-emerald-400');
                        startPolling(60000);
                        refreshBoard();
                        document.dispatchEvent(new CustomEvent('kitchen:orders:changed', { detail: { action: 'reconnected' } }));
                    });
                    connection.bind('unavailable', () => {
                        setLiveStatus('Polling (10s)', 'bg-amber-400');
                        startPolling(10000);
                    });
                    connection.bind('disconnected', () => {
                        setLiveStatus('Polling (10s)', 'bg-amber-400');
                        startPolling(10000);
                    });
                }

                startPolling(60000);
            }

            // Polling is the safety net; the interval loosens once realtime connects.
            startPolling(10000);

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', connectRealtime);
            } else {
                connectRealtime();
            }
        })();
    </script>

    <!-- Kitchen sound alert toggle. -->
    <script>
        (() => {
            const toggle = document.getElementById('kitchen-sound-toggle');
            if (!toggle) return;

            const onIcon = document.getElementById('kitchen-sound-on-icon');
            const offIcon = document.getElementById('kitchen-sound-off-icon');
            const fetchUrl = toggle.dataset.fetchUrl;
            const STORAGE_KEY = 'kitchenSoundEnabled';

            const seenIds = new Set();
            let sound = { sound_url: '', volume: 80 };
            let soundEnabled = true;
            let hasLoadedOnce = false;

            try {
                const stored = window.localStorage.getItem(STORAGE_KEY);
                if (stored !== null) soundEnabled = stored === '1';
            } catch (error) {}

            const updateIcon = () => {
                onIcon?.classList.toggle('hidden', !soundEnabled);
                offIcon?.classList.toggle('hidden', soundEnabled);
                toggle.setAttribute('aria-pressed', soundEnabled ? 'true' : 'false');
                toggle.setAttribute('aria-label', soundEnabled ? 'Mute sound alerts' : 'Unmute sound alerts');
                toggle.title = soundEnabled ? 'Sound on' : 'Sound off';
            };

            const hideSoundBlockedPrompt = () => {
                document.getElementById('kitchen-sound-unlock-banner')?.remove();
            };

            const showSoundBlockedPrompt = () => {
                if (!soundEnabled || document.getElementById('kitchen-sound-unlock-banner')) return;
                const btn = document.createElement('button');
                btn.id = 'kitchen-sound-unlock-banner';
                btn.type = 'button';
                btn.className = 'fixed bottom-4 left-4 z-50 inline-flex items-center gap-2 rounded-full border border-amber-400/80 bg-amber-500 px-4 py-2 text-xs font-bold text-white shadow-xl shadow-amber-500/30 transition hover:bg-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-400';
                btn.textContent = 'Sound blocked by browser — Click to enable kitchen alerts';
                btn.addEventListener('click', () => {
                    unlockKitchenAudio();
                    playAlertSound();
                    hideSoundBlockedPrompt();
                });
                document.body.appendChild(btn);
            };

            const unlockKitchenAudio = () => {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    if (!window.__kitchenAudioCtx || window.__kitchenAudioCtx.state === 'closed') {
                        window.__kitchenAudioCtx = new Ctx();
                    }
                    if (window.__kitchenAudioCtx.state === 'suspended') {
                        window.__kitchenAudioCtx.resume().then(() => {
                            if (window.__kitchenAudioCtx?.state === 'running') {
                                hideSoundBlockedPrompt();
                                document.removeEventListener('pointerdown', unlockKitchenAudio);
                                document.removeEventListener('keydown', unlockKitchenAudio);
                                document.removeEventListener('click', unlockKitchenAudio);
                            }
                        }).catch(() => {});
                    } else if (window.__kitchenAudioCtx.state === 'running') {
                        hideSoundBlockedPrompt();
                        document.removeEventListener('pointerdown', unlockKitchenAudio);
                        document.removeEventListener('keydown', unlockKitchenAudio);
                        document.removeEventListener('click', unlockKitchenAudio);
                    }
                } catch (error) {}
            };

            document.addEventListener('pointerdown', unlockKitchenAudio);
            document.addEventListener('keydown', unlockKitchenAudio);
            document.addEventListener('click', unlockKitchenAudio);

            const playAlertSound = async () => {
                if (!soundEnabled) return;

                const soundUrl = sound.categories?.order?.sound_url || sound.sound_url;
                if (soundUrl) {
                    try {
                        const audio = new Audio(soundUrl);
                        audio.volume = Math.max(0, Math.min(1, Number(sound.volume ?? 80) / 100));
                        await audio.play();
                        hideSoundBlockedPrompt();
                        return;
                    } catch (error) {
                        // Fall through to the generated beep below.
                    }
                }

                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;

                    const ctx = (window.__kitchenAudioCtx && window.__kitchenAudioCtx.state !== 'closed')
                        ? window.__kitchenAudioCtx
                        : new Ctx();
                    window.__kitchenAudioCtx = ctx;
                    if (ctx.state === 'suspended') {
                        await Promise.race([
                            ctx.resume(),
                            new Promise((r) => setTimeout(r, 150)),
                        ]);
                    }
                    if (ctx.state !== 'running') {
                        showSoundBlockedPrompt();
                        return;
                    }
                    hideSoundBlockedPrompt();

                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();

                    osc.type = 'sine';
                    osc.frequency.value = 880;
                    gain.gain.setValueAtTime(0.001, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.3, ctx.currentTime + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
                    osc.connect(gain).connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.36);
                } catch (error) {
                    showSoundBlockedPrompt();
                }
            };

            const checkForNewAlerts = async () => {
                try {
                    const response = await fetch(fetchUrl, {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store',
                    });
                    if (!response.ok) return;

                    const data = await response.json();
                    if (data.sound) sound = data.sound;
                } catch (error) {
                    // Ignore transient errors; the next poll retries.
                }
            };

            toggle.addEventListener('click', () => {
                soundEnabled = !soundEnabled;
                try {
                    window.localStorage.setItem(STORAGE_KEY, soundEnabled ? '1' : '0');
                } catch (error) {}

                updateIcon();

                // Unlock/confirm audio on the user gesture.
                if (soundEnabled) playAlertSound();
            });

            updateIcon();

            document.addEventListener('kitchen:orders:entered', () => {
                playAlertSound();
            });
            document.addEventListener('kitchen:orders:changed', checkForNewAlerts);

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', checkForNewAlerts);
            } else {
                checkForNewAlerts();
            }

            // Fallback if a socket event is missed.
            window.setInterval(checkForNewAlerts, 30000);
        })();
    </script>

</body>
</html>
