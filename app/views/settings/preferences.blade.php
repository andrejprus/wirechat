@if (! $this->isWidget())
    <x-wirechat::actions.open-chats-drawer component="app.settings.chat-appearance" :panel="$this->panel"
        x-show="!term || matches($el.firstElementChild)">
        <x-wirechat::button variant="plain" class="wc-settings-row app-chat-entry" dusk="settings-appearance"
            data-wc-opens="app.settings.chat-appearance" x-bind:aria-current="isCurrentSection($el.dataset.wcOpens)"
            data-wc-search="{{ $themeHeading }}">
            <span class="wc-settings-symbol bg-violet-500"><x-wirechat::settings-icon name="appearance" /></span>
            <span class="min-w-0 flex-1">
                {{ $themeHeading }}
                <small x-data="wirechatPreferences" x-show="available" x-on:wc-appearance-changed.window="mode = $event.detail">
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

@include('app::auth.locale', ['inSettings' => true])
