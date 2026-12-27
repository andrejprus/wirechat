<x-wirechat::button variant="plain" type="submit" class="wc-gradient flex w-full items-center justify-center gap-2 rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500">
    @include('app::auth.icon', ['name' => $icon])
    {{ $label }}
</x-wirechat::button>
