{{-- A list or a section with nothing in it. --}}
@props(['icon' => 'inbox'])

<div {{ $attributes->class('flex flex-col items-center gap-2 px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400') }}>
    <x-wirechat::glyph :name="$icon" bare class="size-8 text-zinc-400 dark:text-zinc-500" />
    <p>{{ $slot }}</p>
</div>
