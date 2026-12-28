{{-- One entry of the chat menu. --}}
@props(['icon', 'danger' => false])

<x-wirechat::button variant="plain" role="menuitem" :icon="$icon" icon-class="me-0!"
    {{ $attributes->class(['wc-dropdown-item min-h-10 pointer-coarse:min-h-11', '!text-red-700 dark:!text-red-400' => $danger]) }}>{{ $slot }}</x-wirechat::button>
