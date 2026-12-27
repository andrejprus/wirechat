@foreach ([null, 'text_size', 'background'] as $setting)
    @continue($setting === 'background' && ! $chatBackgroundLabels)
    <x-wirechat::actions.open-chats-drawer component="app.settings.chat-appearance" :panel="$this->panel"
        :focus-setting="$setting" :data-wc-search-only="(bool) $setting"
        x-cloak x-show="showSetting($el.firstElementChild, $el.hasAttribute('data-wc-search-only'))">
        <button type="button" class="wc-settings-row app-chat-entry"
            dusk="{{ $setting ? 'settings-result-'.$setting : 'settings-chat-appearance' }}"
            data-wc-search="{{ __('app::auth.chat_appearance.'.($setting ?? 'heading')) }} {{ $setting === 'background' ? $chatBackgroundSearch : '' }}">
            <span class="wc-settings-symbol bg-sky-600">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" class="size-5">
                    <path d="M8 3.5h8a5.5 5.5 0 0 1 5.5 5.5v4a5.5 5.5 0 0 1-5.5 5.5h-5.5L5 21v-3.4A5.5 5.5 0 0 1 2.5 13V9A5.5 5.5 0 0 1 8 3.5Z"/>
                    <path d="M9 14.5 12 7l3 7.5m-5-2h4"/>
                </svg>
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
        </button>
    </x-wirechat::actions.open-chats-drawer>
@endforeach
