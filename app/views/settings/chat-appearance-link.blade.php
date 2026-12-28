@foreach ([null, 'text_size', 'background'] as $setting)
    @continue($setting === 'background' && ! $chatBackgroundLabels)
    <x-wirechat::actions.open-chats-drawer component="app.settings.chat-appearance" :panel="$this->panel"
        :focus-setting="$setting" :data-wc-search-only="(bool) $setting"
        x-cloak x-show="showSetting($el.firstElementChild, $el.hasAttribute('data-wc-search-only'))">
        <x-wirechat::button variant="plain" class="wc-settings-row app-chat-entry"
            :data-wc-opens="$setting ? false : 'app.settings.chat-appearance'"
            x-bind:aria-current="isCurrentSection($el.dataset.wcOpens)"
            dusk="{{ $setting ? 'settings-result-'.$setting : 'settings-chat-appearance' }}"
            data-wc-search="{{ __('app::auth.chat_appearance.'.($setting ?? 'heading')) }} {{ $setting === 'background' ? $chatBackgroundSearch : '' }}">
            <span class="wc-settings-symbol bg-sky-600">
                <x-wirechat::icons.chat-appearance class="size-5" />
            </span>
            <span class="min-w-0 flex-1">
                {{ __('app::auth.chat_appearance.'.($setting ?? 'heading')) }}
                <small>
                    @if ($setting)
                        {{ __('app::auth.chat_appearance.heading') }}
                    @else
                        {{ __('app::auth.chat_appearance.text_size') }}
                        @if ($chatBackgroundLabels)
                            · {{ __('app::auth.chat_appearance.background') }}
                        @endif
                    @endif
                </small>
            </span>
            <x-wirechat::icons.chevron-right class="size-4 shrink-0 text-zinc-400" />
        </x-wirechat::button>
    </x-wirechat::actions.open-chats-drawer>
@endforeach
