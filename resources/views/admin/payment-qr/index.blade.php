@extends('admin.layouts.app')

@section('title', 'Settings & Payment QR | Admin Panel')
@section('page-title', 'Restaurant Settings')
@section('page-subtitle', 'Configure store hours, delivery pricing, MMQR payment, and staff notification sounds')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        @if (session('success'))
            <p role="status" class="rounded-xl border border-green-200/80 bg-green-50/80 p-3 text-sm text-green-800 backdrop-blur dark:border-green-900/50 dark:bg-green-950/50 dark:text-green-300">
                {{ session('success') }}
            </p>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200/80 bg-red-50/80 p-4 text-sm text-red-800 backdrop-blur dark:border-red-900/50 dark:bg-red-950/50 dark:text-red-300">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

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

        <section class="admin-glass-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Store Hours &amp; Delivery Settings</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Control whether customers can place online orders and configure delivery pricing.</p>

            <form method="POST" action="{{ route('admin.store-settings.update') }}" class="mt-5 grid gap-5 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="admin-glass-subcard flex cursor-pointer items-center justify-between gap-4 p-4">
                        <div>
                            <span class="block text-sm font-semibold text-stone-800 dark:text-stone-100">Restaurant Open for Orders</span>
                            <span class="block text-xs text-stone-500 dark:text-stone-400">Turn off when closed or kitchen is paused so customers cannot pay for new orders.</span>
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

        {{-- Restaurant-Wide Notification Defaults --}}
        <section class="admin-glass-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Restaurant Notification Defaults</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Shared defaults for all staff when new orders or payment reviews arrive. Staff members can override these below.</p>

            <form method="POST" action="{{ route('admin.settings.notifications.update') }}" class="mt-5 grid gap-5 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="admin-glass-subcard flex cursor-pointer items-center justify-between gap-4 p-4">
                        <div>
                            <span class="block text-sm font-semibold text-stone-800 dark:text-stone-100">Enable Notification Sound by Default</span>
                            <span class="block text-xs text-stone-500 dark:text-stone-400">Play an alert sound for new orders and MMQR payments needing review.</span>
                        </div>
                        <input
                            type="checkbox"
                            name="notification_sound_enabled"
                            value="1"
                            @checked($notificationSoundEnabled)
                            class="h-5 w-5 rounded border-stone-300 text-orange-600 focus:ring-orange-500"
                        >
                    </label>
                </div>

                <div class="sm:col-span-2">
                    <label for="default_notification_sound" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Default Built-In Sound
                    </label>
                    <select
                        id="default_notification_sound"
                        name="default_notification_sound"
                        class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                        @foreach ($builtInSounds as $sound)
                            <option value="{{ $sound['key'] }}" @selected($defaultNotificationSound === $sound['key'])>
                                {{ $sound['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                        Save Restaurant Defaults
                    </button>
                </div>
            </form>
        </section>

        {{-- Personal Staff Sound Preferences --}}
        <section class="admin-glass-card p-6">
            @php
                $soundMode = $personalPref?->sound_enabled === null
                    ? 'default'
                    : ($personalPref->sound_enabled ? 'enabled' : 'disabled');
                $personalSoundKey = $personalPref?->sound_key ?? 'default';
                $personalVolume = $personalPref?->volume ?? 80;
            @endphp
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">My Staff Sound Preferences</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Personal preferences for your account ({{ Auth::user()?->name }}). Overrides restaurant defaults when set.</p>
                </div>
                <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                    Active: {{ $resolvedSound['sound_enabled'] ? ucfirst($resolvedSound['sound_key']) . ' (' . $resolvedSound['volume'] . '%)' : 'Muted' }}
                </span>
            </div>

            <form method="POST" action="{{ route('admin.notifications.preferences.update') }}" class="mt-5 grid gap-5 sm:grid-cols-2" id="staff-sound-prefs-form">
                @csrf
                <div>
                    <label for="sound_mode" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Sound Mode
                    </label>
                    <select
                        id="sound_mode"
                        name="sound_mode"
                        class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                        <option value="default" @selected($soundMode === 'default')>Use Restaurant Default ({{ $notificationSoundEnabled ? 'Enabled' : 'Disabled' }})</option>
                        <option value="enabled" @selected($soundMode === 'enabled')>Always Enabled for Me</option>
                        <option value="disabled" @selected($soundMode === 'disabled')>Muted for Me</option>
                    </select>
                </div>

                <div>
                    <label for="sound_key" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Notification Sound
                    </label>
                    <select
                        id="sound_key"
                        name="sound_key"
                        class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                        <option value="default" @selected($personalSoundKey === 'default')>Use Restaurant Default ({{ ucfirst($defaultNotificationSound) }})</option>
                        @foreach ($builtInSounds as $sound)
                            <option value="{{ $sound['key'] }}" data-sound-url="{{ $sound['url'] }}" @selected($personalSoundKey === $sound['key'])>
                                {{ $sound['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="sound_volume" class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                            Volume
                        </label>
                        <span id="sound-volume-label" class="text-xs font-bold text-orange-600 dark:text-orange-400">{{ $personalVolume }}%</span>
                    </div>
                    <input
                        id="sound_volume"
                        name="volume"
                        type="range"
                        min="0"
                        max="100"
                        value="{{ $personalVolume }}"
                        class="w-full accent-orange-500"
                    >
                </div>

                <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="test-staff-sound-btn" class="admin-btn-neutral px-4 py-2 text-sm">
                            Test Sound
                        </button>
                        <span id="test-staff-sound-status" class="text-xs text-stone-500 dark:text-stone-400">
                            Browsers may require clicking Test Sound once to allow audio alerts.
                        </span>
                    </div>

                    <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                        Save My Sound Preferences
                    </button>
                </div>
            </form>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const volumeInput = document.getElementById('sound_volume');
            const volumeLabel = document.getElementById('sound-volume-label');
            const soundSelect = document.getElementById('sound_key');
            const testBtn = document.getElementById('test-staff-sound-btn');
            const statusEl = document.getElementById('test-staff-sound-status');
            const defaultSoundUrl = @json(asset('sounds/' . $defaultNotificationSound . '.wav'));

            volumeInput?.addEventListener('input', () => {
                if (volumeLabel) volumeLabel.textContent = `${volumeInput.value}%`;
            });

            testBtn?.addEventListener('click', async () => {
                const selectedOpt = soundSelect?.selectedOptions?.[0];
                const url = selectedOpt?.dataset?.soundUrl || defaultSoundUrl;
                const vol = Math.max(0, Math.min(1, Number(volumeInput?.value ?? 80) / 100));

                try {
                    const audio = new Audio(url);
                    audio.volume = vol;
                    await audio.play();
                    if (statusEl) {
                        statusEl.textContent = 'Sound played! Browser audio is unlocked for notifications.';
                        statusEl.className = 'text-xs font-medium text-emerald-600 dark:text-emerald-400';
                    }
                } catch (err) {
                    if (statusEl) {
                        statusEl.textContent = 'Playback blocked by browser. Check mute/autoplay settings and click Test Sound again.';
                        statusEl.className = 'text-xs font-medium text-red-600 dark:text-red-400';
                    }
                }
            });
        });
    </script>
@endsection
