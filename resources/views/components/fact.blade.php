@props(['label', 'value' => null])

<div {{ $attributes->class(['min-w-0', 'col-span-full' => mb_strlen((string) $value) > 36]) }}>
    <dt class="truncate text-xs text-zinc-500 dark:text-zinc-400" title="{{ $label }}">{{ $label }}</dt>
    <dd class="mt-0.5 min-w-0 text-sm font-medium" dir="auto">
        @if (mb_strlen((string) $value) > 120)
            <p class="wrap-anywhere whitespace-pre-line">{{ $value }}</p>
        @elseif (filled($value))
            <x-wirechat::line :value="$value" />
        @endif
        {{ $slot }}
    </dd>
</div>
