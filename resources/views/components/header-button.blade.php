{{-- A round icon button in the chat header. --}}
<x-wirechat::button variant="plain" {{ $attributes->class('cursor-pointer inline-flex size-9 items-center justify-center rounded-full text-zinc-600 transition-colors hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500') }}>
    {{ $slot }}
</x-wirechat::button>
