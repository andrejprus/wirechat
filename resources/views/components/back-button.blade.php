<x-wirechat::button variant="plain" {{ $attributes->merge(['aria-label' => __('wirechat::chat.accessibility.back')])->class('p-2 ml-0 text-gray-600 dark:text-gray-300 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800') }}>
    <x-wirechat::icons.grp-arrow-left class="w-5 h-5" />
</x-wirechat::button>
