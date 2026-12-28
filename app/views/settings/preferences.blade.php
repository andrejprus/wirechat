@isset ($securityFooterComponent)
    <x-wirechat::actions.open-chats-drawer component="wirechat.chats.settings.security-privacy"
        :widget="$this->isWidget()" :panel="$this->panel" focus-setting="account-deletion"
        x-cloak x-show="term && matches($el.firstElementChild)">
        <x-wirechat::settings-link icon="lock" dusk="settings-result-account-deletion"
            :label="__('account::removal.title')"
            :keywords="__('account::removal.ask_deletion').' '.__('account::removal.search_deletion')"
            :description="__('wirechat::chats.settings.options.security_privacy.label')" />
    </x-wirechat::actions.open-chats-drawer>
@endisset

@if (! $this->isWidget())
    <x-wirechat::actions.open-chats-drawer component="app.settings.chat-appearance" :panel="$this->panel"
        x-show="!term || matches($el.firstElementChild)">
        <x-wirechat::button variant="plain" class="wc-settings-row app-chat-entry" dusk="settings-appearance"
            data-wc-opens="app.settings.chat-appearance" x-bind:aria-current="isCurrentSection($el.dataset.wcOpens)"
            data-wc-search="{{ $themeHeading }}">
            <span class="wc-settings-symbol bg-violet-500"><x-wirechat::settings-icon name="appearance" /></span>
            <span class="min-w-0 flex-1">
                {{ $themeHeading }}
                <small x-data="wirechatPreferences" data-saved="{{ __('wirechat::toasts.appearance_saved') }}" x-show="available" x-on:wc-appearance-changed.window="mode = $event.detail">
                    @foreach ($themeModes as $mode => $label)
                        <span x-show="mode === '{{ $mode }}'">{{ $label }}</span>
                    @endforeach
                </small>
            </span>
            <x-wirechat::icons.chevron-right class="size-4 shrink-0 text-zinc-400" />
        </x-wirechat::button>
    </x-wirechat::actions.open-chats-drawer>
    {{-- Found by the search only: each leads to its control in the section above. --}}
    @foreach ($appearanceSettings as $setting => $label)
        <x-wirechat::actions.open-chats-drawer component="app.settings.chat-appearance" :panel="$this->panel"
            :focus-setting="$setting" x-cloak x-show="term && matches($el.firstElementChild)">
            <x-wirechat::settings-link icon="appearance" dusk="settings-result-{{ $setting }}" :label="$label"
                :keywords="$appearanceKeywords[$setting] ?? ''" :description="$themeHeading" />
        </x-wirechat::actions.open-chats-drawer>
    @endforeach
@endif

<x-wirechat::actions.open-chats-drawer component="app.settings.language" :widget="$this->isWidget()" :panel="$this->panel"
    x-show="!term || matches($el.firstElementChild)">
    <x-wirechat::button variant="plain" class="wc-settings-row" dusk="settings-language" data-wc-opens="app.settings.language"
        x-bind:aria-current="isCurrentSection($el.dataset.wcOpens)" data-wc-search="{{ __('app::auth.language') }}">
        <span class="wc-settings-symbol bg-sky-500"><x-wirechat::settings-icon name="language" /></span>
        <span class="min-w-0 flex-1">
            {{ __('app::auth.language') }}
            <small class="app-locale-value" translate="no" lang="{{ $currentLocale }}">{{ $locales[$currentLocale] ?? $currentLocale }}</small>
        </span>
        <x-wirechat::icons.chevron-right class="size-4 shrink-0 text-zinc-400" />
    </x-wirechat::button>
</x-wirechat::actions.open-chats-drawer>

@include('wirechat::livewire.chats.settings.partials.date-time-entry')

@if (! $this->isWidget())
    <x-wirechat::actions.open-chats-drawer component="app.settings.devices" :panel="$this->panel"
        x-show="!term || matches($el.firstElementChild)">
        <x-wirechat::button variant="plain" class="wc-settings-row" dusk="settings-devices" data-wc-opens="app.settings.devices"
            x-bind:aria-current="isCurrentSection($el.dataset.wcOpens)" data-wc-search="{{ __('account::devices.title') }} {{ __('account::signins.recent') }}">
            <span class="wc-settings-symbol bg-violet-500"><x-wirechat::settings-icon name="lock" /></span>
            <span class="min-w-0 flex-1">{{ __('account::devices.title') }}</span>
            <x-wirechat::icons.chevron-right class="size-4 shrink-0 text-zinc-400" />
        </x-wirechat::button>
    </x-wirechat::actions.open-chats-drawer>
@endif
