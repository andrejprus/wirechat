<div class="min-h-screen w-full bg-[var(--wc-light-primary)] text-gray-900 dark:bg-[var(--wc-dark-primary)] dark:text-white">
    <x-wirechat::drawer-header :title="__('wirechat::countries.title')" :title-id="'wc-title-'.$this->getId()" />

    <section class="flex flex-col gap-3 px-4 pb-4">
        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::countries.existing') }}</p>

        @error('allowedCountries')
            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
        @enderror

        <x-wirechat::button variant="primary" wire:click="save" wire:loading.attr="disabled" wire:target="save" class="self-end" dusk="save_countries" icon="check">
            {{ __('wirechat::countries.save') }}
        </x-wirechat::button>

        <x-wirechat::country-picker :rows="$countryRows" :chosen="$chosenCountries" />
    </section>
</div>
