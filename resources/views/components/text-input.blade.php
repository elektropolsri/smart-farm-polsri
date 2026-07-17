@props(['disabled' => false])

<input @disabled($disabled)
    {{ $attributes->merge([
        'class' => '
                                w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800
                                shadow-theme-xs placeholder:text-gray-400
                                focus:border-primary-300 focus:outline-hidden focus:ring-3 focus:ring-primary-500/10
                                dark:border-gray-700 dark:bg-dark-900 dark:text-white/90
                                dark:placeholder:text-white/30 dark:focus:border-primary-800',
    ]) }} />
