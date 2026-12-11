@extends('admin.layouts.app')

@section('title', 'Festival Themes | Admin Panel')
@section('page-title', 'Restaurant Settings')
@section('page-subtitle', 'Configure optional customer-facing festive themes and decorative effects')

@section('content')
    <div class="mx-auto w-full max-w-6xl">
        @include('admin.settings._nav')

        <div class="grid gap-6 lg:grid-cols-12">
            <section class="admin-glass-card p-6 lg:col-span-7">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Appearance &amp; Festival Themes</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Festive themes stay off until you explicitly enable them. Optional start/end dates restrict when an enabled theme is shown.
                </p>

                <form method="POST" action="{{ route('admin.settings.appearance.update') }}" class="mt-5 space-y-5">
                    @csrf
                    <div>
                        <label for="festival_preset" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                            Festival Preset
                        </label>
                        <select
                            id="festival_preset"
                            name="preset"
                            class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                        >
                            @foreach ($presets as $key => $meta)
                                <option value="{{ $key }}" @selected(old('preset', $theme->preset) === $key)>
                                    {{ $meta['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-3">
                        <label class="admin-glass-subcard flex cursor-pointer items-center justify-between gap-4 p-4">
                            <div>
                                <span class="block text-sm font-semibold text-stone-800 dark:text-stone-100">Enable Festival Theme</span>
                                <span class="block text-xs text-stone-500 dark:text-stone-400">Activate the selected theme on customer-facing menu pages.</span>
                            </div>
                            <input
                                type="checkbox"
                                name="is_enabled"
                                value="1"
                                @checked(old('is_enabled', $theme->is_enabled))
                                class="h-5 w-5 rounded border-stone-300 text-orange-600 focus:ring-orange-500"
                            >
                        </label>

                        <label class="admin-glass-subcard flex cursor-pointer items-center justify-between gap-4 p-4">
                            <div>
                                <span class="block text-sm font-semibold text-stone-800 dark:text-stone-100">Enable Decorative Animations</span>
                                <span class="block text-xs text-stone-500 dark:text-stone-400">Gentle falling snow, lantern motes, or water sparkles (respects reduced motion).</span>
                            </div>
                            <input
                                type="checkbox"
                                name="effects_enabled"
                                value="1"
                                @checked(old('effects_enabled', $theme->effects_enabled))
                                class="h-5 w-5 rounded border-stone-300 text-orange-600 focus:ring-orange-500"
                            >
                        </label>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="starts_at" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                                Start Date (Optional)
                            </label>
                            <input
                                id="starts_at"
                                name="starts_at"
                                type="date"
                                value="{{ old('starts_at', $theme->starts_at?->format('Y-m-d')) }}"
                                class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                            >
                        </div>

                        <div>
                            <label for="ends_at" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                                End Date (Optional)
                            </label>
                            <input
                                id="ends_at"
                                name="ends_at"
                                type="date"
                                value="{{ old('ends_at', $theme->ends_at?->format('Y-m-d')) }}"
                                class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                            >
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                            Save Festival Theme
                        </button>
                    </div>
                </form>
            </section>

            <section class="admin-glass-card p-6 lg:col-span-5">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Theme Preview</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Sample customer header banner for the selected preset.</p>

                <div id="festival-preview-box" class="mt-4 overflow-hidden rounded-2xl border border-stone-200 bg-white p-5 shadow-sm dark:border-stone-700 dark:bg-stone-900">
                    <span id="festival-preview-badge" class="inline-flex items-center gap-1.5 rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-700">
                        Default
                    </span>
                    <h3 id="festival-preview-title" class="mt-3 text-base font-bold text-stone-900 dark:text-white">
                        None (Default Theme)
                    </h3>
                    <p id="festival-preview-desc" class="mt-1 text-xs leading-relaxed text-stone-500 dark:text-stone-400">
                        Standard RestoMenu warm orange theme with no seasonal overlay.
                    </p>
                </div>

                <div class="mt-4 rounded-xl border border-stone-200/70 bg-stone-50/70 p-3 text-xs text-stone-600 dark:border-stone-800 dark:bg-stone-950/50 dark:text-stone-400">
                    Current Visitor Status:
                    <span class="font-semibold {{ $theme->isActiveOn() ? 'text-emerald-600 dark:text-emerald-400' : 'text-stone-700 dark:text-stone-300' }}">
                        {{ $theme->isActiveOn() ? 'Active (' . $presets[$theme->preset]['label'] . ')' : 'Inactive' }}
                    </span>
                </div>
            </section>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const presets = @json($presets);
            const selectEl = document.getElementById('festival_preset');
            const boxEl = document.getElementById('festival-preview-box');
            const badgeEl = document.getElementById('festival-preview-badge');
            const titleEl = document.getElementById('festival-preview-title');
            const descEl = document.getElementById('festival-preview-desc');

            const styles = {
                none: { box: 'border-stone-200 bg-white dark:border-stone-700 dark:bg-stone-900', badge: 'bg-orange-100 text-orange-700' },
                christmas: { box: 'border-emerald-300 bg-gradient-to-br from-emerald-50 via-white to-red-50 dark:border-emerald-700 dark:from-emerald-950/60 dark:to-red-950/40', badge: 'bg-red-100 text-red-700' },
                thadingyut: { box: 'border-amber-300 bg-gradient-to-br from-amber-50 via-orange-50 to-yellow-50 dark:border-amber-700 dark:from-amber-950/60 dark:to-orange-950/40', badge: 'bg-amber-100 text-amber-800' },
                thingyan: { box: 'border-sky-300 bg-gradient-to-br from-sky-50 via-cyan-50 to-amber-50 dark:border-sky-700 dark:from-sky-950/60 dark:to-cyan-950/40', badge: 'bg-sky-100 text-sky-700' },
            };

            const syncPreview = () => {
                const key = selectEl?.value || 'none';
                const meta = presets[key] || presets.none;
                const st = styles[key] || styles.none;
                if (boxEl) boxEl.className = `mt-4 overflow-hidden rounded-2xl border p-5 shadow-sm transition ${st.box}`;
                if (badgeEl) {
                    badgeEl.className = `inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ${st.badge}`;
                    badgeEl.textContent = meta.badge;
                }
                if (titleEl) titleEl.textContent = meta.label;
                if (descEl) descEl.textContent = meta.description;
            };

            selectEl?.addEventListener('change', syncPreview);
            syncPreview();
        });
    </script>
@endsection
