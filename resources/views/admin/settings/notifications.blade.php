@extends('admin.layouts.app')

@section('title', 'Notification Settings | Admin Panel')
@section('page-title', 'Restaurant Settings')
@section('page-subtitle', 'Configure restaurant notification defaults and your personal sound preferences')

@section('content')
    <div class="mx-auto w-full max-w-6xl space-y-6">
        @include('admin.settings._nav')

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
                        Default Sound File
                    </label>
                    @if (empty($builtInSounds))
                        <p class="rounded-xl border border-dashed border-stone-300 bg-stone-50 px-3.5 py-2.5 text-xs text-stone-500 dark:border-stone-700 dark:bg-stone-800/50 dark:text-stone-400">
                            No supported audio files (.mp3, .wav, .ogg, .m4a) found in <code class="font-mono">public/sounds</code>.
                        </p>
                    @else
                        <select
                            id="default_notification_sound"
                            name="default_notification_sound"
                            class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                        >
                            @foreach ($builtInSounds as $sound)
                                <option value="{{ $sound['key'] }}" @selected($defaultNotificationSound === $sound['key'])>
                                    {{ $sound['label'] }} ({{ $sound['extension'] }})
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                        Save Restaurant Defaults
                    </button>
                </div>
            </form>
        </section>

        <section class="admin-glass-card p-6">
            @php
                $soundMode = $personalPref?->sound_enabled === null
                    ? 'default'
                    : ($personalPref->sound_enabled ? 'enabled' : 'disabled');
                $personalSoundKey = $personalPref?->sound_key ?? 'default';
                $personalVolume = $personalPref?->volume ?? 80;
                $defaultSoundMeta = ($defaultNotificationSound && isset($builtInSounds[$defaultNotificationSound]))
                    ? $builtInSounds[$defaultNotificationSound]
                    : (reset($builtInSounds) ?: null);
                $defaultSoundUrl = $defaultSoundMeta['url'] ?? null;
                $activeSoundMeta = ($resolvedSound['sound_key'] && isset($builtInSounds[$resolvedSound['sound_key']]))
                    ? $builtInSounds[$resolvedSound['sound_key']]
                    : null;
                $activeSoundLabel = $activeSoundMeta['label'] ?? ($resolvedSound['sound_key'] ?: 'None');
            @endphp

            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">My Staff Sound Picker</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Personal alert settings for {{ Auth::user()?->name }}. Preview any sound without changing your current selection.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        id="sound-unsaved-badge"
                        class="hidden items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300"
                        role="status"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        Unsaved changes
                    </span>
                    <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                        Active: {{ $resolvedSound['sound_enabled'] ? $activeSoundLabel . ' (' . $resolvedSound['volume'] . '%)' : 'Muted' }}
                    </span>
                </div>
            </div>

            <form
                method="POST"
                action="{{ route('admin.notifications.preferences.update') }}"
                class="mt-5 space-y-5"
                id="staff-sound-prefs-form"
                data-initial-mode="{{ $soundMode }}"
                data-initial-sound="{{ $personalSoundKey }}"
                data-initial-volume="{{ $personalVolume }}"
            >
                @csrf

                {{-- Sound Mode segmented / select --}}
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

                {{-- Mobile Phone Style Sound Picker List --}}
                <div>
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                            Select Alert Tone
                        </span>
                        <span id="sound-preview-status" class="text-xs text-stone-500 dark:text-stone-400" aria-live="polite">
                            Tap Preview to test playback
                        </span>
                    </div>

                    @if (empty($builtInSounds))
                        <div class="rounded-2xl border border-dashed border-stone-300 bg-stone-50/70 p-6 text-center dark:border-stone-700 dark:bg-stone-900/50">
                            <p class="text-sm font-semibold text-stone-700 dark:text-stone-200">No supported sound files found</p>
                            <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">
                                Add <code class="font-mono">.mp3</code>, <code class="font-mono">.wav</code>, <code class="font-mono">.ogg</code>, or <code class="font-mono">.m4a</code> files to <code class="font-mono">public/sounds</code> to enable tone selection.
                            </p>
                            <input type="hidden" name="sound_key" value="default">
                        </div>
                    @else
                        <div role="radiogroup" aria-label="Notification alert tones" class="max-h-96 divide-y divide-stone-200/80 overflow-y-auto rounded-2xl border border-stone-200/90 bg-white/80 shadow-sm dark:divide-stone-800 dark:border-stone-700/80 dark:bg-stone-900/70">
                            {{-- Restaurant Default Option --}}
                            @php($isDefaultSelected = old('sound_key', $personalSoundKey) === 'default')
                            <div
                                data-sound-row="default"
                                class="flex items-center justify-between gap-3 px-4 py-3.5 transition focus-within:ring-2 focus-within:ring-inset focus-within:ring-orange-500 {{ $isDefaultSelected ? 'bg-orange-50/90 dark:bg-orange-500/15' : 'hover:bg-stone-50/80 dark:hover:bg-stone-800/50' }}"
                            >
                                <label for="sound-opt-default" class="flex min-w-0 flex-1 cursor-pointer items-center gap-3">
                                    <input
                                        id="sound-opt-default"
                                        type="radio"
                                        name="sound_key"
                                        value="default"
                                        @checked($isDefaultSelected)
                                        class="h-4 w-4 shrink-0 border-stone-300 text-orange-500 focus:ring-orange-500 dark:border-stone-600 dark:bg-stone-800"
                                    >
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-stone-900 dark:text-white">
                                            Restaurant Default ({{ $defaultSoundMeta['label'] ?? 'None' }})
                                        </p>
                                        <p class="text-xs text-stone-500 dark:text-stone-400">
                                            Automatically follows restaurant-wide setting
                                        </p>
                                    </div>
                                </label>

                                @if ($defaultSoundUrl)
                                    <button
                                        type="button"
                                        data-sound-preview
                                        data-sound-url="{{ $defaultSoundUrl }}"
                                        data-sound-label="Restaurant Default"
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 shadow-sm transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300"
                                    >
                                        <svg class="h-3.5 w-3.5 text-orange-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M8 5v14l11-7z" />
                                        </svg>
                                        <span data-preview-text>Preview</span>
                                    </button>
                                @endif
                            </div>

                            {{-- Discovered Local Sounds --}}
                            @foreach ($builtInSounds as $sound)
                                @php($isSelected = old('sound_key', $personalSoundKey) === $sound['key'])
                                <div
                                    data-sound-row="{{ $sound['key'] }}"
                                    class="flex items-center justify-between gap-3 px-4 py-3.5 transition focus-within:ring-2 focus-within:ring-inset focus-within:ring-orange-500 {{ $isSelected ? 'bg-orange-50/90 dark:bg-orange-500/15' : 'hover:bg-stone-50/80 dark:hover:bg-stone-800/50' }}"
                                >
                                    <label for="sound-opt-{{ md5($sound['key']) }}" class="flex min-w-0 flex-1 cursor-pointer items-center gap-3">
                                        <input
                                            id="sound-opt-{{ md5($sound['key']) }}"
                                            type="radio"
                                            name="sound_key"
                                            value="{{ $sound['key'] }}"
                                            @checked($isSelected)
                                            class="h-4 w-4 shrink-0 border-stone-300 text-orange-500 focus:ring-orange-500 dark:border-stone-600 dark:bg-stone-800"
                                        >
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <p class="truncate text-sm font-semibold text-stone-900 dark:text-white">
                                                    {{ $sound['label'] }}
                                                </p>
                                                <span class="shrink-0 rounded bg-stone-100 px-1.5 py-0.5 text-[10px] font-bold text-stone-600 dark:bg-stone-800 dark:text-stone-300">
                                                    {{ $sound['extension'] }}
                                                </span>
                                            </div>
                                            <p class="truncate text-xs text-stone-500 dark:text-stone-400">
                                                {{ $sound['filename'] }}
                                            </p>
                                        </div>
                                    </label>

                                    <button
                                        type="button"
                                        data-sound-preview
                                        data-sound-url="{{ $sound['url'] }}"
                                        data-sound-label="{{ $sound['label'] }}"
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 shadow-sm transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300"
                                    >
                                        <svg class="h-3.5 w-3.5 text-orange-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M8 5v14l11-7z" />
                                        </svg>
                                        <span data-preview-text>Preview</span>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Volume Slider --}}
                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="sound_volume" class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                            Alert Volume
                        </label>
                        <span id="sound-volume-label" class="text-xs font-bold text-orange-600 dark:text-orange-400">{{ old('volume', $personalVolume) }}%</span>
                    </div>
                    <input
                        id="sound_volume"
                        name="volume"
                        type="range"
                        min="0"
                        max="100"
                        value="{{ old('volume', $personalVolume) }}"
                        class="w-full accent-orange-500"
                    >
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-200/70 pt-4 dark:border-stone-800">
                    <p class="text-xs text-stone-500 dark:text-stone-400">
                        Previewing a sound does not change your saved preference until you click Save.
                    </p>
                    <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                        Save My Sound Preferences
                    </button>
                </div>
            </form>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('staff-sound-prefs-form');
            const modeSelect = document.getElementById('sound_mode');
            const volumeInput = document.getElementById('sound_volume');
            const volumeLabel = document.getElementById('sound-volume-label');
            const unsavedBadge = document.getElementById('sound-unsaved-badge');
            const statusEl = document.getElementById('sound-preview-status');
            const radios = Array.from(document.querySelectorAll('input[name="sound_key"]'));
            const rows = Array.from(document.querySelectorAll('[data-sound-row]'));
            const previewButtons = Array.from(document.querySelectorAll('[data-sound-preview]'));

            let activeAudio = null;
            let activePreviewBtn = null;

            const syncSelectedRows = () => {
                const selectedVal = radios.find((r) => r.checked)?.value || 'default';
                rows.forEach((row) => {
                    const isSelected = row.dataset.soundRow === selectedVal;
                    row.classList.toggle('bg-orange-50/90', isSelected);
                    row.classList.toggle('dark:bg-orange-500/15', isSelected);
                    row.classList.toggle('hover:bg-stone-50/80', !isSelected);
                    row.classList.toggle('dark:hover:bg-stone-800/50', !isSelected);
                });
            };

            const syncUnsavedState = () => {
                if (!form || !unsavedBadge) return;
                const currentMode = modeSelect?.value || 'default';
                const currentSound = radios.find((r) => r.checked)?.value || 'default';
                const currentVol = String(volumeInput?.value ?? '80');

                const dirty =
                    currentMode !== form.dataset.initialMode ||
                    currentSound !== form.dataset.initialSound ||
                    currentVol !== form.dataset.initialVolume;

                unsavedBadge.classList.toggle('hidden', !dirty);
                unsavedBadge.classList.toggle('inline-flex', dirty);
            };

            const stopActivePreview = () => {
                if (activeAudio) {
                    activeAudio.pause();
                    activeAudio.currentTime = 0;
                    activeAudio = null;
                }
                if (activePreviewBtn) {
                    const txt = activePreviewBtn.querySelector('[data-preview-text]');
                    if (txt) txt.textContent = 'Preview';
                    activePreviewBtn = null;
                }
            };

            modeSelect?.addEventListener('change', syncUnsavedState);
            radios.forEach((r) => r.addEventListener('change', () => {
                syncSelectedRows();
                syncUnsavedState();
            }));
            volumeInput?.addEventListener('input', () => {
                if (volumeLabel) volumeLabel.textContent = `${volumeInput.value}%`;
                syncUnsavedState();
            });

            previewButtons.forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const url = btn.dataset.soundUrl;
                    const label = btn.dataset.soundLabel || 'Sound';
                    if (!url) return;

                    stopActivePreview();

                    const audio = new Audio(url);
                    audio.volume = Math.max(0, Math.min(1, Number(volumeInput?.value ?? 80) / 100));
                    activeAudio = audio;
                    activePreviewBtn = btn;

                    const txt = btn.querySelector('[data-preview-text]');
                    if (txt) txt.textContent = 'Playing...';

                    audio.addEventListener('ended', () => {
                        if (activeAudio === audio) {
                            stopActivePreview();
                        }
                    });

                    try {
                        await audio.play();
                        if (statusEl) {
                            statusEl.textContent = `Previewing ${label}`;
                            statusEl.className = 'text-xs font-medium text-emerald-600 dark:text-emerald-400';
                        }
                    } catch (err) {
                        stopActivePreview();
                        if (statusEl) {
                            statusEl.textContent = 'Playback blocked by browser. Check device mute/autoplay settings and try Preview again.';
                            statusEl.className = 'text-xs font-medium text-red-600 dark:text-red-400';
                        }
                    }
                });
            });
        });
    </script>
@endsection
