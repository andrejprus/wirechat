<div class="wc-settings-page">
    <x-wirechat::settings-header :title="__('wirechat::chats.settings.edit_profile')" :title-id="'wc-title-'.$this->getId()"
        dusk="settings-profile-heading" />

    <form wire:submit="save" data-wc-settings-form tabindex="-1" class="wc-settings-body space-y-4" novalidate>
        <div class="wc-settings-group space-y-4 p-4">
            <div>
                <label class="mb-1.5 block text-sm font-semibold" for="wc-name-{{ $this->getId() }}">{{ __('app::auth.fields.name') }}</label>
                <input type="text" id="wc-name-{{ $this->getId() }}" wire:model="name" name="name" autocomplete="name"
                    autofocus required maxlength="255" dir="auto" dusk="settings-profile-name"
                    class="block h-11 w-full rounded-xl border border-zinc-300 bg-transparent px-3 text-base focus:border-primary-500 focus:ring-1 focus:ring-primary-500 focus:outline-none dark:border-zinc-600"
                    @error('name') aria-invalid="true" aria-describedby="wc-name-error-{{ $this->getId() }}" @enderror>
                @error('name')
                    <p class="mt-1.5 text-sm text-red-600 dark:text-red-400" role="alert" id="wc-name-error-{{ $this->getId() }}">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <p class="text-sm font-semibold">{{ __('app::auth.fields.email') }}</p>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $account->email }}</p>
            </div>
        </div>
        <button type="submit" wire:loading.attr="disabled" wire:target="save" dusk="settings-profile-save"
            class="min-h-11 w-full rounded-xl bg-primary-600 px-4 py-2 text-[15px] font-semibold text-white hover:bg-primary-700 disabled:opacity-60">
            {{ __('wirechat::chat.actions.edit_message.save') }}
        </button>
    </form>
</div>
