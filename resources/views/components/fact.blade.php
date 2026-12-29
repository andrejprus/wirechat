@props(['label', 'value' => null, 'icon' => null])

<div {{ $attributes->class(['min-w-0', 'col-span-full' => mb_strlen((string) $value) > 36]) }}>
    @if ($icon)
        <dt class="flex min-w-0 items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400" title="{{ $label }}"><x-wirechat::glyph :name="$icon" flush /><span class="truncate">{{ $label }}</span></dt>
    @else
        <dt class="truncate text-xs text-zinc-500 dark:text-zinc-400" title="{{ $label }}">{{ $label }}</dt>
    @endif
    <dd class="mt-0.5 min-w-0 text-sm font-medium" dir="auto">
        @if (mb_strlen((string) $value) > 120)
            <p class="wrap-anywhere whitespace-pre-line">{{ $value }}</p>
        @elseif (filled($value))
            <x-wirechat::line :value="$value" />
        @endif
        {{ $slot }}
    </dd>
</div>
