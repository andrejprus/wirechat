{{-- The confirming action at the end of a dialog header. `inactive` while there is nothing to confirm. --}}
@props(['inactive' => false, 'icon', 'iconMirror' => false])

<x-wirechat::button variant="plain" :icon="$icon" :icon-mirror="$iconMirror" :disabled="$inactive"
    {{ $attributes->class([
        'p-2 whitespace-nowrap disabled:cursor-not-allowed cursor-pointer disabled:hover:bg-inherit ml-0 text-gray-600 dark:text-gray-300 hover:bg-[var(--wc-light-secondary)] hover:dark:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800',
        'cursor-not-allowed hover:bg-none dark:hover:bg-inherit hover:bg-inherit opacity-70' => $inactive,
    ]) }}>
    {{ $slot }}
</x-wirechat::button>
