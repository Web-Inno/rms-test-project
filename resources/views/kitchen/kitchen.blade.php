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
            background: -webkit-linear-gradient(to right, #8b2012, #a76508);  /* Chrome 10-25, Safari 5.1-6 */
            background: linear-gradient(to right, #a3200f, #a76508); /* W3C, IE 10+/ Edge, Firefox 16+, Chrome 26+, Opera 12+, Safari 7+ */

        }


        .card{
            animation: topDown 6s;
            animation-iteration-count: infinite;
        }
          

        /* for img animatioin */
        @keyframes topDown {
        from{
            transform: translate(0px, 4px);
            filter: drop-shadow(0px 30px 30px rgba(0,20,200,0.3));
            
        }

        50%{
            transform: translate(0px, 12px);
            filter: drop-shadow(0px 30px 30px rgba(0,20,200,0.5));
        }

        to{
            transform: translate(0px, 4px);
            filter: drop-shadow(0px 30px 30px rgba(0,20,200,0.3));
        }
        }
    </style>
</head>
<body>

     <nav class="flex justify-center items-center mt-5">
        <div class="flex items-center gap-4 bg-[rgba(20,20,20,0.5)] backdrop-blur-3xl mt-5 px-4 py-2 rounded-3xl w-70 md:w-80 lg:w-100 border border-white">
            <a href="{{ route('admin.home') }}">
                <h3 class="text-[white] text-2xl font-extrabold font-sans cursor-pointer" >RestoMenu</h3>
            </a>

            <div class="ml-auto flex items-center gap-2">
                <button type="button" id="kitchen-sound-toggle"
                    data-fetch-url="{{ route('admin.notifications.index') }}"
                    aria-label="Mute sound alerts" aria-pressed="true" title="Sound on"
                    class="relative inline-flex h-9 w-9 items-center justify-center rounded-4xl text-white transition hover:bg-[#222] active:bg-[#111] focus:outline-none focus:ring-2 focus:ring-white">
                    <svg id="kitchen-sound-on-icon" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0h6z" />
                    </svg>
                    <svg id="kitchen-sound-off-icon" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0h6z" />
                        <path stroke-linecap="round" d="M3 3l18 18" />
                    </svg>
                </button>

                <button onclick="toggleFullScreen()" class="shrink-0 hover:bg-[#222] active:bg-[#111] rounded-4xl p-0.5">
                    <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-8 text-white">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                    </svg>
                </button>
            </div>

        </div>
     </nav>

    <!-- javascript for full screen mode inside small nav bar -->
     <script>
        function toggleFullScreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch((err) => {
                    alert(`Error attempting to enable full-screen mode: ${err.message} (${err.name})`);
                });
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                }
            }
        }
     </script>


    <section id="kitchen-orders" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3" aria-live="polite">
        @php
            $typeLabels = ['dine_in' => 'Dine-in', 'delivery' => 'Home Delivery', 'pickup' => 'Counter Pickup'];
        @endphp

        @forelse ($orders as $order)
            @php
                $headline = $order->table?->name
                    ?? $order->customer_name
                    ?? $order->order_number;
                $minutes = (int) $order->created_at?->diffInMinutes(now());
            @endphp

            <div class="flex flex-col text-black bg-[rgba(20,20,20,0.5)] backdrop-blur-2xl w-70 md:w-55 lg:w-50 h-full m-auto my-10 rounded-2xl p-0 shadow-[0px_2px_5px_#ee7642] hover:shadow-[0px_2px_30px_#ee7642] transition duration-500 active:shadow-none card">
                <div class="bg-white rounded-t-2xl px-3 py-2 flex items-center">
                    <h2 class="text-black font-sans font-bold mr-2">{{ $headline }}</h2>
                    <span class="text-black ml-auto border border-black py-0.5 px-2 rounded-2xl">{{ $minutes }} Minutes</span>
                </div>

                <div class="text-white px-5 py-5">
                    @foreach ($order->items as $item)
                        <p>{{ $loop->iteration }}. {{ $item->quantity }}&times; {{ $item->menu?->name ?? 'Removed item' }}</p>
                        @if (filled($item->notes))
                            <p class="pl-3 text-xs text-amber-200">&mdash; {{ $item->notes }}</p>
                        @endif
                    @endforeach
                </div>

                 <!-- special instructions from users -->
                <div class="px-5 rounded-2xl mt-5 mb-5">
                    <h3 class="text-white font-bold text-[18px]">Special Instructions</h3>
                    <p class="text-white mt-3 font-semibold text-[14px]">Less Oil, less spicy</p>
                </div>

                <!-- table no and order no -->

                <div class="px-5 mt-3 flex flex-wrap gap-2">
                    <span class="bg-white text-black px-2 rounded-2xl">Table No. </span>
                    <span class="bg-orange-600 px-2 text-white rounded-2xl">Order No. </span>
                </div>

                <div class="bg-white mt-auto py-2 rounded-b-2xl text-center text-black">
                    {{ $typeLabels[$order->order_type] ?? ucfirst(str_replace('_', ' ', (string) $order->order_type)) }}
                </div>
            </div>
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

            let refreshTimer = null;
            let inFlight = false;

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
                        board.replaceChildren(...fresh.childNodes);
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
                    startPolling(10000);
                    return;
                }

                window.Echo.private('admin.orders')
                    .listen('.order.created', handleOrderEvent)
                    .listen('.order.updated', handleOrderEvent);

                const connection = window.Echo.connector?.pusher?.connection;
                if (connection) {
                    connection.bind('connected', () => {
                        startPolling(60000);
                        refreshBoard();
                        document.dispatchEvent(new CustomEvent('kitchen:orders:changed', { detail: { action: 'reconnected' } }));
                    });
                    connection.bind('unavailable', () => startPolling(10000));
                    connection.bind('disconnected', () => startPolling(10000));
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

            const playAlertSound = async () => {
                if (!soundEnabled) return;

                if (sound.sound_url) {
                    try {
                        const audio = new Audio(sound.sound_url);
                        audio.volume = Math.max(0, Math.min(1, Number(sound.volume ?? 80) / 100));
                        await audio.play();
                        return;
                    } catch (error) {
                        // Fall through to the generated beep below.
                    }
                }

                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;

                    const ctx = new Ctx();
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
                    osc.onended = () => ctx.close().catch(() => {});
                } catch (error) {}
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

                    const items = Array.isArray(data.items) ? data.items : [];
                    const newUnread = items.find((item) => item.id && !item.is_read && !seenIds.has(Number(item.id)));
                    items.forEach((item) => {
                        if (item.id) seenIds.add(Number(item.id));
                    });

                    if (hasLoadedOnce && newUnread && newUnread.play_sound !== false) {
                        playAlertSound();
                    }
                    hasLoadedOnce = true;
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
