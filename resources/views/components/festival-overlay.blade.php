@php
    $festivalTheme = \App\Models\FestivalTheme::activeForVisitor();
@endphp

@if ($festivalTheme)
    @php
        $preset = $festivalTheme->preset;
        $effectsEnabled = (bool) $festivalTheme->effects_enabled;
        $presetMeta = \App\Models\FestivalTheme::PRESETS[$preset] ?? null;

        $bannerClasses = match ($preset) {
            'christmas' => 'border-emerald-200/70 bg-gradient-to-r from-emerald-600/90 via-red-600/85 to-emerald-600/90 text-white',
            'thadingyut' => 'border-amber-300/70 bg-gradient-to-r from-amber-500/90 via-orange-500/90 to-amber-500/90 text-white',
            'thingyan' => 'border-sky-300/70 bg-gradient-to-r from-sky-500/90 via-cyan-500/90 to-amber-500/90 text-white',
            default => 'border-orange-200 bg-orange-500 text-white',
        };
    @endphp

    <div
        class="border-b px-4 py-1.5 text-center text-xs font-semibold shadow-sm {{ $bannerClasses }}"
        data-festival-banner="{{ $preset }}"
    >
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-2">
            <span>
                @if ($preset === 'christmas')
                    &#10052;
                @elseif ($preset === 'thadingyut')
                    &#10024;
                @elseif ($preset === 'thingyan')
                    &#128167;
                @endif
                {{ $presetMeta['badge'] ?? 'Season\'s Greetings' }}
            </span>

            @if ($effectsEnabled)
                <button
                    type="button"
                    id="festival-effects-toggle"
                    class="rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-medium text-white transition hover:bg-white/30 focus:outline-none focus:ring-2 focus:ring-white/80"
                >
                    Pause effects
                </button>
            @endif
        </div>
    </div>

    @if ($effectsEnabled)
        <style>
            @keyframes rmFestivalFall {
                0% { transform: translateY(-10vh) translateX(0); opacity: 0; }
                15% { opacity: 0.75; }
                85% { opacity: 0.75; }
                100% { transform: translateY(105vh) translateX(18px); opacity: 0; }
            }
            @keyframes rmFestivalFloat {
                0%, 100% { transform: translateY(0); opacity: 0.45; }
                50% { transform: translateY(-10px); opacity: 0.85; }
            }
            .rm-festival-particle {
                animation: rmFestivalFall var(--dur, 12s) linear infinite;
                animation-delay: var(--delay, 0s);
            }
            .rm-festival-mote {
                animation: rmFestivalFloat var(--dur, 5s) ease-in-out infinite;
                animation-delay: var(--delay, 0s);
            }
            @media (prefers-reduced-motion: reduce) {
                .rm-festival-particle,
                .rm-festival-mote {
                    animation: none !important;
                    display: none !important;
                }
            }
            .rm-festival-paused .rm-festival-particle,
            .rm-festival-paused .rm-festival-mote {
                animation: none !important;
                display: none !important;
            }
        </style>

        <div
            id="festival-effects-layer"
            aria-hidden="true"
            class="pointer-events-none fixed inset-0 z-20 overflow-hidden"
        >
            @for ($i = 0; $i < 10; $i++)
                @php
                    $left = ($i * 10 + 4) . '%';
                    $dur = (9 + ($i % 5) * 2) . 's';
                    $delay = (($i % 4) * -2.5) . 's';
                @endphp
                @if ($preset === 'christmas')
                    <span
                        class="rm-festival-particle absolute -top-6 text-sm text-sky-200/80 dark:text-sky-100/60"
                        style="left: {{ $left }}; --dur: {{ $dur }}; --delay: {{ $delay }};"
                    >&#10052;</span>
                @elseif ($preset === 'thadingyut')
                    <span
                        class="rm-festival-mote absolute h-2.5 w-2.5 rounded-full bg-amber-400/60 blur-[0.5px]"
                        style="left: {{ $left }}; top: {{ 12 + ($i % 4) * 18 }}%; --dur: {{ 4 + ($i % 3) }}s; --delay: {{ $delay }};"
                    ></span>
                @elseif ($preset === 'thingyan')
                    <span
                        class="rm-festival-particle absolute -top-6 h-2.5 w-1.5 rounded-full bg-sky-400/55"
                        style="left: {{ $left }}; --dur: {{ $dur }}; --delay: {{ $delay }};"
                    ></span>
                @endif
            @endfor
        </div>

        <script>
            (function () {
                const STORAGE_KEY = 'festivalEffectsDisabled';
                const layer = document.getElementById('festival-effects-layer');
                const btn = document.getElementById('festival-effects-toggle');
                if (!layer || !btn) return;

                const applyState = (disabled) => {
                    layer.classList.toggle('rm-festival-paused', disabled);
                    btn.textContent = disabled ? 'Resume effects' : 'Pause effects';
                };

                let isDisabled = false;
                try {
                    isDisabled = localStorage.getItem(STORAGE_KEY) === '1';
                } catch {}
                applyState(isDisabled);

                btn.addEventListener('click', () => {
                    isDisabled = !isDisabled;
                    try {
                        localStorage.setItem(STORAGE_KEY, isDisabled ? '1' : '0');
                    } catch {}
                    applyState(isDisabled);
                });
            })();
        </script>
    @endif
@endif
