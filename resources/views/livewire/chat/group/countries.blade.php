<x-wirechat::settings-page :title="__('wirechat::countries.title')" :title-id="'wc-title-'.$this->getId()" close="closeChatDrawer">
    <div class="wc-settings-body">
        <div class="wc-settings-group flex flex-col gap-3 p-4">
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::countries.existing') }}</p>

            @error('allowedCountries')
                <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
            @enderror

            <x-wirechat::country-picker :rows="$countryRows" :chosen="$chosenCountries" />
        </div>
    </div>

    <x-wirechat::settings-footer class="flex justify-end">
        <x-wirechat::button variant="primary" wire:click="save" wire:loading.attr="disabled" wire:target="save" dusk="save_countries" icon="check">
            {{ __('wirechat::countries.save') }}
        </x-wirechat::button>
    </x-wirechat::settings-footer>
</x-wirechat::settings-page>
