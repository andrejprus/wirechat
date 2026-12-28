{{-- A block that opens and closes in the browser; a Livewire update leaves it as the reader set it. --}}
@props(['title', 'icon' => null, 'count' => null, 'open' => false, 'tone' => null])

<details wire:ignore.self @if ($open) open @endif {{ $attributes->class([
    'group min-w-0 rounded-xl border bg-white dark:bg-zinc-900',
    'border-zinc-200 dark:border-zinc-800' => $tone !== 'danger',
    'border-red-300 dark:border-red-900' => $tone === 'danger',
]) }}>
    <summary @class(['flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500', 'text-red-700 dark:text-red-400' => $tone === 'danger'])>
        @if ($icon)<x-wirechat::glyph :name="$icon" />@endif
        <span class="min-w-0 wrap-anywhere">{{ $title }}</span>
        @if ($count)<x-wirechat::badge tone="accent">{{ $count }}</x-wirechat::badge>@endif
        <x-wirechat::glyph name="down" bare class="ms-auto size-4 shrink-0 text-zinc-500 group-open:rotate-180 dark:text-zinc-400" />
    </summary>
    <div class="flex min-w-0 flex-col gap-3 border-t border-zinc-200 p-4 dark:border-zinc-800">{{ $slot }}</div>
</details>
