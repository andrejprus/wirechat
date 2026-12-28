{{-- The button under a paged list. Attributes say what it calls. --}}
<section class="w-full justify-center flex my-3">
    <x-wirechat::button variant="plain" icon="down" {{ $attributes->class('text-sm dark:text-white hover:text-gray-700 transition-colors dark:hover:text-gray-400') }}>
        {{ $slot }}
    </x-wirechat::button>
</section>
