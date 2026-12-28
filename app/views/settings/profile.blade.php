<x-wirechat::settings-page :title="__('wirechat::chats.settings.edit_profile')" :title-id="'wc-title-'.$this->getId()"
    heading-dusk="settings-profile-heading">
    @assets
        @vite('resources/js/profile.ts')
    @endassets

    <form x-data="WirechatProfileEditor()" x-on:submit.prevent="saveProfile()" x-on:place-chosen="followPlace()" data-wc-settings-form tabindex="-1"
        data-zone-url="{{ route('account.zone') }}"
        x-bind:aria-busy="busy || saving ? 'true' : 'false'" x-bind:data-wc-unsaved="dirty"
        class="flex min-h-0 flex-1 flex-col" novalidate>
        <div class="wc-settings-body space-y-4" x-on:wc-profile-updated.window="$wire.$refresh()">
            @if ($hasStatuses)
                <x-wirechat::status-entry :status="$ownStatus" :widget="$this->isWidget()" :panel="$this->panel" class="flex justify-center px-3" />
            @endif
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
            @if ($offersPhone)
                <fieldset class="min-w-0" data-wc-section="phone">
                    <legend class="wc-settings-label">{{ __('account::discovery.phone.label') }}</legend>
                    <div class="wc-settings-group space-y-3 p-4">
                        <x-wirechat::label for="phone-{{ $this->getId() }}" class="sr-only">{{ __('account::discovery.phone.label') }}</x-wirechat::label>
                        <x-wirechat::input type="tel" id="phone-{{ $this->getId() }}" wire:model="phone" wire:keydown.enter.prevent="savePhone"
                            maxlength="40" autocomplete="tel" placeholder="{{ $diallingCode }}" dir="ltr" dusk="phone"
                            aria-describedby="phone-hint-{{ $this->getId() }}"
                            class="wc-input w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />
                        <p id="phone-hint-{{ $this->getId() }}" class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('account::discovery.phone.hint', ['code' => $diallingCode]) }}</p>
                        @error('phone')
                            <x-wirechat::field-error x-init="revealError($el)">{{ $message }}</x-wirechat::field-error>
                        @enderror
                        <x-wirechat::button variant="secondary" wire:click="savePhone" wire:loading.attr="disabled" wire:target="savePhone" dusk="save_phone" icon="check">
                            {{ __('account::discovery.phone.save') }}
                        </x-wirechat::button>
                    </div>
                </fieldset>
            @endif
            @if ($offersBirthDate)
                <fieldset class="min-w-0" data-wc-section="birth">
                    <legend class="wc-settings-label">{{ __('account::birth.label') }}</legend>
                    <div class="wc-settings-group space-y-3 p-4">
                        @if ($hasBirthDate)
                            <p class="text-sm" dusk="birth_date_kept">{{ __('account::birth.kept') }}</p>
                        @else
                            <x-wirechat::label for="birth-date-{{ $this->getId() }}" class="sr-only">{{ __('account::birth.label') }}</x-wirechat::label>
                            <x-wirechat::input type="date" id="birth-date-{{ $this->getId() }}" wire:model="birthDate" wire:keydown.enter.prevent="saveBirthDate"
                                min="1900-01-01" max="{{ $latestBirthDate }}" autocomplete="bday" dusk="birth_date"
                                class="wc-input w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />
                            <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('account::birth.hint') }}</p>
                            @error('birthDate')
                                <x-wirechat::field-error x-init="revealError($el)">{{ $message }}</x-wirechat::field-error>
                            @enderror
                            <x-wirechat::button variant="secondary" wire:click="saveBirthDate" wire:loading.attr="disabled" wire:target="saveBirthDate" dusk="save_birth_date" icon="check">
                                {{ __('account::birth.save') }}
                            </x-wirechat::button>
                        @endif
                    </div>
                </fieldset>
            @endif
        </div>
        <x-wirechat::settings-footer class="flex gap-2">
            <x-wirechat::button variant="plain" x-cloak x-show="dirty" x-on:click="discard()" x-bind:disabled="busy || saving" data-wc-discard
                dusk="settings-profile-discard" icon="reset"
                class="min-h-11 shrink-0 rounded-xl bg-white px-4 py-2 text-[15px] font-semibold text-zinc-700 hover:bg-zinc-50 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-none disabled:opacity-60 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800">
                {{ __('account::announcements.discard') }}
            </x-wirechat::button>
            <x-wirechat::button variant="plain" type="submit" x-bind:disabled="busy || saving || invalid" x-bind:aria-busy="saving" dusk="settings-profile-save"
                class="wc-gradient min-h-11 w-full rounded-xl bg-primary-600 px-4 py-2 text-[15px] font-semibold text-white hover:bg-primary-700 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:outline-none disabled:opacity-60 dark:focus-visible:ring-offset-zinc-950" icon="check">
                {{ __('wirechat::chat.actions.edit_message.save') }}
            </x-wirechat::button>
        </x-wirechat::settings-footer>
    </form>
</x-wirechat::settings-page>
