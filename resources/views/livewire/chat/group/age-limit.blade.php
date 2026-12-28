<x-wirechat::settings-page :title="__('wirechat::age.title')" :title-id="'wc-title-'.$this->getId()" close="closeChatDrawer">
    <div class="wc-settings-body">
        <div class="wc-settings-group flex flex-col gap-3 p-4">
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::age.hint') }}</p>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::age.existing') }}</p>

            <x-wirechat::label for="minimum-age">{{ __('wirechat::age.title') }}</x-wirechat::label>
            <x-wirechat::select glyph="cake" :glyphs="['' => 'ban']" id="minimum-age" wire:model="minimumAge" dusk="minimum_age">
                <option value="">{{ __('wirechat::age.none') }}</option>
                @foreach ($ages as $age)
                    <option value="{{ $age }}">{{ __('wirechat::age.option', ['age' => $age]) }}</option>
                @endforeach
            </x-wirechat::select>

            @error('minimumAge')
                <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
            @enderror
        </div>
    </div>

    <x-wirechat::settings-footer class="flex justify-end">
        <x-wirechat::button variant="primary" wire:click="save" wire:loading.attr="disabled" wire:target="save" dusk="save_age_limit" icon="check">
            {{ __('wirechat::age.save') }}
        </x-wirechat::button>
    </x-wirechat::settings-footer>
</x-wirechat::settings-page>
