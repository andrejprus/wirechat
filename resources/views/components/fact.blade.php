{{-- One named value of a record; put several in x-wirechat::facts. --}}
@props(['label'])

<div {{ $attributes->class('min-w-0') }}>
    <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
    <dd class="mt-0.5 text-sm font-medium wrap-anywhere whitespace-pre-line" dir="auto">{{ $slot }}</dd>
</div>
