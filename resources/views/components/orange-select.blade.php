@props([
    'name',
    'options' => [],
    'selected' => null,
    'labelId' => null,
])

@php
    $selectedValue = (string) ($selected ?? array_key_first($options) ?? '');
    $selectedText = $options[$selectedValue] ?? reset($options) ?: 'Select';
@endphp

<div class="relative" data-orange-select>
    <input type="hidden" name="{{ $name }}" value="{{ $selectedValue }}" data-orange-select-input>
    <button
        type="button"
        @if ($labelId) aria-labelledby="{{ $labelId }}" @endif
        aria-haspopup="listbox"
        aria-expanded="false"
        data-orange-select-trigger
        class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-left text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
    >
        <span class="truncate" data-orange-select-label>{{ $selectedText }}</span>
        <svg class="h-4 w-4 shrink-0 text-orange-500 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
        </svg>
    </button>
    <div
        role="listbox"
        data-orange-select-menu
        class="absolute left-0 right-0 z-50 mt-1.5 hidden max-h-64 overflow-y-auto rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
    >
        @foreach ($options as $optVal => $optText)
            @php $isOptActive = (string) $optVal === $selectedValue; @endphp
            <button
                type="button"
                role="option"
                data-orange-select-option="{{ $optVal }}"
                data-orange-select-text="{{ $optText }}"
                aria-selected="{{ $isOptActive ? 'true' : 'false' }}"
                class="{{ ! $loop->first ? 'mt-0.5 ' : '' }}flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $isOptActive ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
            >
                <span class="truncate">{{ $optText }}</span>
            </button>
        @endforeach
    </div>
</div>
