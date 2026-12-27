@props(['icon' => null])
<button type="button" {{ $attributes->class('wc-dropdown-item') }}>
    @if ($icon)
        <x-wirechat::icon :icon="$icon" class="size-4 sm:size-4 " />
    @endif
    {{ $slot }}
</button>
