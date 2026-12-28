{{-- A pill button of the voice and video recorder. --}}
@props(['tone' => 'outline', 'icon', 'iconMirror' => false])

<x-wirechat::button variant="plain" :icon="$icon" :icon-mirror="$iconMirror"
    {{ $attributes->class([
        'rounded-full outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500',
        'border border-zinc-300 px-3 py-1.5 text-zinc-700 hover:bg-zinc-200 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-700' => $tone === 'outline',
        'wc-gradient bg-red-600 px-4 py-1.5 font-medium text-white hover:bg-red-700 focus-visible:ring-offset-2' => $tone === 'record',
        'wc-gradient bg-primary-600 px-4 py-1.5 font-medium text-white hover:bg-primary-700 focus-visible:ring-offset-2' => $tone === 'send',
    ]) }}>{{ $slot }}</x-wirechat::button>
