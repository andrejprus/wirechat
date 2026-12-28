<div class="min-h-screen w-full bg-[var(--wc-light-primary)] text-gray-900 dark:bg-[var(--wc-dark-primary)] dark:text-white">
    <x-wirechat::drawer-header :title="__('wirechat::group_password.title')" :title-id="'wc-title-'.$this->getId()" />

    <form wire:submit="save" class="flex flex-col gap-3 px-4 py-4">
        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::group_password.hint') }}</p>

        <x-wirechat::label for="{{ $this->getId() }}-password">{{ __('wirechat::group_password.new') }}</x-wirechat::label>
        <x-wirechat::input id="{{ $this->getId() }}-password" type="password" wire:model="password" maxlength="72" autocomplete="new-password" dusk="group_password_field"
            class="wc-input w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />

        @error('password')
            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
        @enderror

        <div class="flex flex-wrap items-center justify-end gap-3">
            @if ($hasPassword)
                <x-wirechat::button variant="link" wire:click="remove" data-wc-danger wire:confirm="{{ __('wirechat::group_password.remove_confirm') }}" wire:loading.attr="disabled" wire:target="save,remove" dusk="remove_group_password" icon="trash">
                    {{ __('wirechat::group_password.remove') }}
                </x-wirechat::button>
            @endif

            <x-wirechat::button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="save,remove" dusk="save_group_password" icon="check">
                {{ __('wirechat::group_password.save') }}
            </x-wirechat::button>
        </div>
    </form>
</div>
