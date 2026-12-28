<x-wirechat::settings-page :title="__('wirechat::chats.settings.edit_profile')" :title-id="'wc-title-'.$this->getId()"
    heading-dusk="settings-profile-heading">
    @assets
        @vite('resources/js/profile.ts')
    @endassets

    <form x-data="WirechatProfileEditor()" x-on:submit.prevent="saveProfile()" x-on:place-chosen="followPlace()" data-wc-settings-form tabindex="-1"
        data-zone-url="{{ route('account.zone') }}"
        x-bind:aria-busy="busy || saving ? 'true' : 'false'" x-bind:data-wc-unsaved="dirty"
        class="flex min-h-0 flex-1 flex-col" novalidate>
        <div class="wc-settings-body space-y-4">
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
        <x-wirechat::settings-footer class="flex gap-2">
            <x-wirechat::button variant="plain" x-cloak x-show="dirty" x-on:click="discard()" x-bind:disabled="busy || saving" data-wc-discard
                dusk="settings-profile-discard" icon="reset"
                class="min-h-11 shrink-0 rounded-xl bg-white px-4 py-2 text-[15px] font-semibold text-zinc-700 hover:bg-zinc-50 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-none disabled:opacity-60 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800">
                {{ __('account::announcements.discard') }}
            </x-wirechat::button>
            <x-wirechat::button variant="plain" type="submit" x-bind:disabled="busy || saving || invalid" dusk="settings-profile-save"
                class="wc-gradient min-h-11 w-full rounded-xl bg-primary-600 px-4 py-2 text-[15px] font-semibold text-white hover:bg-primary-700 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:outline-none disabled:opacity-60 dark:focus-visible:ring-offset-zinc-950" icon="check">
                {{ __('wirechat::chat.actions.edit_message.save') }}
            </x-wirechat::button>
        </x-wirechat::settings-footer>
    </form>
</x-wirechat::settings-page>
