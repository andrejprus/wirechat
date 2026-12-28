<div class="wc-settings-page">
    @assets
        @vite('resources/js/profile.ts')
    @endassets

    <x-wirechat::settings-header :title="__('wirechat::chats.settings.edit_profile')" :title-id="'wc-title-'.$this->getId()"
        dusk="settings-profile-heading" />

    <form x-data="WirechatProfileEditor()" x-on:submit.prevent="saveProfile()" x-on:place-chosen="followPlace()" data-wc-settings-form tabindex="-1"
        data-zone-url="{{ route('account.zone') }}"
        x-bind:aria-busy="busy || saving ? 'true' : 'false'"
        class="flex min-h-0 flex-1 flex-col" novalidate>
        <div class="wc-settings-body flex-[0_1_auto] space-y-4 pb-3">
            @if ($canChoosePhoto || $photoUrl)
                @include('app::settings.photo')
            @endif
            @error('photo')
                <x-wirechat::field-error class="justify-center px-2" x-init="revealError($el)">{{ $message }}</x-wirechat::field-error>
            @enderror
            @foreach ($sections as $section)
                @if ($section['note'])
                    <p class="px-3 pt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $section['note'] }}</p>
                @endif
                <fieldset class="min-w-0" data-wc-section="{{ $section['key'] }}">
                    <legend class="wc-settings-label">{{ $section['title'] }}</legend>
                    <div class="wc-settings-group space-y-4 p-4">
                        @foreach ($section['fields'] as $field)
                            @include('app::settings.field')
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
        <div class="shrink-0 border-t border-zinc-200 px-4 pt-3 pb-4 dark:border-zinc-800">
            <x-wirechat::button variant="plain" type="submit" x-bind:disabled="busy || saving || invalid" dusk="settings-profile-save"
                class="wc-gradient min-h-11 w-full rounded-xl bg-primary-600 px-4 py-2 text-[15px] font-semibold text-white hover:bg-primary-700 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:outline-none disabled:opacity-60 dark:focus-visible:ring-offset-zinc-950" icon="check">
                {{ __('wirechat::chat.actions.edit_message.save') }}
            </x-wirechat::button>
        </div>
    </form>
</div>
