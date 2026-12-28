<div class="min-h-screen w-full bg-[var(--wc-light-primary)] text-gray-900 dark:bg-[var(--wc-dark-primary)] dark:text-white">
    <x-wirechat::drawer-header :title="__('wirechat::age.title')" :title-id="'wc-title-'.$this->getId()" />

    <section class="flex flex-col gap-3 px-4 pb-4">
        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::age.hint') }}</p>
        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::age.existing') }}</p>

        <x-wirechat::label for="minimum-age">{{ __('wirechat::age.title') }}</x-wirechat::label>
        <x-wirechat::select id="minimum-age" wire:model="minimumAge" dusk="minimum_age"
            class="w-full rounded-lg border border-zinc-200 bg-white p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
            <option value="">{{ __('wirechat::age.none') }}</option>
            @foreach ($ages as $age)
                <option value="{{ $age }}">{{ __('wirechat::age.option', ['age' => $age]) }}</option>
            @endforeach
        </x-wirechat::select>

        @error('minimumAge')
            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
        @enderror

        <x-wirechat::button variant="primary" wire:click="save" wire:loading.attr="disabled" wire:target="save" class="self-end" dusk="save_age_limit" icon="check">
            {{ __('wirechat::age.save') }}
        </x-wirechat::button>
    </section>
</div>
