{{-- A titled block of a page. "actions" sits beside the title, "tone" danger marks a block that destroys data. --}}
@props(['title' => null, 'icon' => null, 'tone' => null, 'flush' => false])

<section {{ $attributes->class([
    'min-w-0 rounded-xl border bg-white dark:bg-zinc-900',
    'border-zinc-200 dark:border-zinc-800' => $tone !== 'danger',
    'border-red-300 dark:border-red-900' => $tone === 'danger',
]) }}>
    @if ($title)
        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
            <h2 @class(['flex min-w-0 items-center gap-2 text-sm font-semibold wrap-anywhere', 'text-red-700 dark:text-red-400' => $tone === 'danger'])>@if ($icon)<x-wirechat::glyph :name="$icon" />@endif{{ $title }}</h2>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif
    <div @class(['flex min-w-0 flex-col gap-3', 'p-4' => ! $flush])>{{ $slot }}</div>
</section>
