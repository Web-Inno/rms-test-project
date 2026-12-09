@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-stone-300 bg-white/80 text-stone-900 focus:border-orange-500 focus:ring-orange-500 rounded-xl shadow-sm dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100']) }}>
