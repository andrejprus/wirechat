@props(['label', 'icon' => null])

<x-wirechat::label {{ $attributes->class('flex min-w-0 flex-col gap-1.5 text-sm font-medium text-zinc-700 dark:text-zinc-300') }}>
    @if ($icon)
        <span class="flex min-w-0 items-center gap-1.5"><x-wirechat::glyph :name="$icon" flush /><span class="truncate">{{ $label }}</span></span>
    @else
        <span>{{ $label }}</span>
    @endif
    {{ $slot }}
</x-wirechat::label>
