{{-- A label above its control, for selects and file pickers. --}}
@props(['label'])

<x-wirechat::label {{ $attributes->class('flex min-w-0 flex-col gap-1.5 text-sm font-medium text-zinc-700 dark:text-zinc-300') }}>
    <span>{{ $label }}</span>
    {{ $slot }}
</x-wirechat::label>
