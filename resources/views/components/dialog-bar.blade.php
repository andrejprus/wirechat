{{-- Title bar of a native dialog: its heading, then the button that closes it. --}}
@props(['closeLabel'])

<div class="flex items-center justify-between gap-2 border-b border-zinc-200 p-3 dark:border-zinc-700">
    {{ $slot }}
    <x-wirechat::button variant="plain" x-on:click="close()" icon="x" class="min-h-10 cursor-pointer rounded-lg px-3 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ $closeLabel }}</x-wirechat::button>
</div>
