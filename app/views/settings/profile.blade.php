<div class="wc-settings-page">
    @include('app::settings.photo-script')

    <x-wirechat::settings-header :title="__('wirechat::chats.settings.edit_profile')" :title-id="'wc-title-'.$this->getId()"
        dusk="settings-profile-heading" />

    <form x-data="WirechatProfileEditor()" x-on:submit.prevent="saveProfile()" data-wc-settings-form tabindex="-1"
        x-bind:aria-busy="busy || saving ? 'true' : 'false'"
        class="flex min-h-0 flex-1 flex-col" novalidate>
        <div class="wc-settings-body flex-[0_1_auto] space-y-3 pb-2">
            @if ($canChoosePhoto || $photoUrl)
                @include('app::settings.photo')
            @endif
            @error('photo')
                <p class="px-2 text-center text-sm text-red-600 dark:text-red-400" role="alert" x-init="$nextTick(() => $el.scrollIntoView({ block: 'nearest' }))">{{ $message }}</p>
            @enderror
            <div class="wc-settings-group space-y-3 p-4">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold" for="wc-name-{{ $this->getId() }}">{{ __('app::auth.fields.name') }}</label>
                    <input type="text" id="wc-name-{{ $this->getId() }}" wire:model="name" name="name" autocomplete="name"
                        autofocus required maxlength="255" dir="auto" dusk="settings-profile-name"
                        class="block h-11 w-full rounded-xl border border-zinc-300 bg-transparent px-3 text-base focus:border-primary-500 focus:ring-1 focus:ring-primary-500 focus:outline-none dark:border-zinc-600"
                        @error('name') aria-invalid="true" aria-describedby="wc-name-error-{{ $this->getId() }}" @enderror>
                    @error('name')
                        <p class="mt-1.5 text-sm text-red-600 dark:text-red-400" role="alert" x-init="$nextTick(() => $el.scrollIntoView({ block: 'nearest' }))" id="wc-name-error-{{ $this->getId() }}">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                    <p class="text-sm font-semibold">{{ __('app::auth.fields.email') }}</p>
                    <p class="min-w-0 text-sm text-zinc-600 dark:text-zinc-400" dir="auto">{{ $account->email }}</p>
                </div>
            </div>
        </div>
        <button type="submit" x-bind:disabled="busy || saving || invalid" dusk="settings-profile-save"
            class="mx-4 mt-2 mb-4 min-h-11 shrink-0 rounded-xl bg-primary-600 px-4 py-2 text-[15px] font-semibold text-white hover:bg-primary-700 disabled:opacity-60">
            {{ __('wirechat::chat.actions.edit_message.save') }}
        </button>
    </form>
</div>
