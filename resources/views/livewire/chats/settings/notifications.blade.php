<x-wirechat::settings-page :title="__('wirechat::chats.settings.notifications.heading')" :title-id="'wc-title-'.$this->getId()"
    heading-dusk="settings-notifications-heading">

    <div class="wc-settings-body space-y-4">
        @foreach ([['enabled'], ['messages', 'groups'], ['sound']] as $group)
            <div class="wc-settings-group divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($group as $key)
                    <x-wirechat::label data-wc-setting="{{ $key }}" wire:key="notification-{{ $key }}" tabindex="-1"
                        @class(['wc-settings-row', 'cursor-pointer' => $key === 'enabled' || $this->enabled, 'opacity-50' => $key !== 'enabled' && ! $this->enabled])>
                        <span class="min-w-0 flex-1">
                            {{ __('wirechat::chats.settings.notifications.options.'.$key.'.label') }}
                            <small id="wc-{{ $this->getId() }}-{{ $key }}">
                                {{ __('wirechat::chats.settings.notifications.options.'.$key.'.description') }}
                            </small>
                        </span>
                        <x-wirechat::switch :on="$this->{$key}"
                            :disabled="$key !== 'enabled' && ! $this->enabled"
                            :wire:click="'toggleNotificationSetting(\''.$key.'\')'"
                            wire:loading.attr="disabled" wire:target="toggleNotificationSetting"
                            dusk="settings-notifications-{{ $key }}-toggle"
                            aria-describedby="wc-{{ $this->getId() }}-{{ $key }}"
                            aria-label="{{ __('wirechat::chats.settings.notifications.options.'.$key.'.label') }}"
                        />
                    </x-wirechat::label>
                @endforeach
            </div>
        @endforeach

        {{-- The menu of choices reaches outside its group. --}}
        <div class="wc-settings-group overflow-visible!">
            <div data-wc-setting="content" tabindex="-1"
                @class(['wc-settings-row flex-wrap', 'opacity-50' => ! $this->enabled])>
                <span class="min-w-0 flex-1">
                    <span id="wc-{{ $this->getId() }}-content-label">{{ __('wirechat::chats.settings.notifications.content.label') }}</span>
                    <small id="wc-{{ $this->getId() }}-content">
                        {{ __('wirechat::chats.settings.notifications.content.'.($content === 'hidden' ? 'hidden_hint' : 'description')) }}
                    </small>
                </span>
                <div class="w-full">
                    <x-wirechat::dropdown class="w-72! font-normal">
                        <x-slot name="trigger" class="w-full">
                            <x-wirechat::button variant="plain" dusk="settings-notifications-content" :disabled="! $this->enabled"
                                wire:loading.attr="disabled" wire:target="setNotificationContent"
                                aria-expanded="false" x-bind:aria-expanded="open.toString()" x-on:keydown.down.prevent="openChoices"
                                aria-labelledby="wc-{{ $this->getId() }}-content-label wc-{{ $this->getId() }}-content-value"
                                aria-describedby="wc-{{ $this->getId() }}-content"
                                class="flex min-h-11 w-full cursor-pointer items-center gap-2 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-start text-base outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-default dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
                                <x-wirechat::glyph :name="$contentGlyphs[$content]" />
                                <span id="wc-{{ $this->getId() }}-content-value" class="min-w-0 flex-1">{{ __('wirechat::chats.settings.notifications.content.'.$content) }}</span>
                                <x-wirechat::icons.chevron-down-bold class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />
                            </x-wirechat::button>
                        </x-slot>
                        <x-slot name="content">
                            <div role="radiogroup" aria-labelledby="wc-{{ $this->getId() }}-content-label" x-on:keydown="moveChoice($event)">
                                @foreach ($contentChoices as $choice)
                                    <x-wirechat::dropdown-item role="radio" aria-checked="{{ $content === $choice ? 'true' : 'false' }}"
                                        tabindex="{{ $content === $choice ? 0 : -1 }}" wire:key="content-{{ $choice }}"
                                        wire:click="setNotificationContent('{{ $choice }}')" dusk="settings-notifications-content-{{ $choice }}">
                                        <x-wirechat::glyph :name="$contentGlyphs[$choice]" />
                                        <span class="min-w-0 flex-1">{{ __('wirechat::chats.settings.notifications.content.'.$choice) }}</span>
                                        <x-wirechat::glyph name="check" @class(['text-wc-brand', 'invisible' => $content !== $choice]) />
                                    </x-wirechat::dropdown-item>
                                @endforeach
                            </div>
                        </x-slot>
                    </x-wirechat::dropdown>
                </div>
            </div>
        </div>
    </div>

    @if ($offerBrowserNotifications ?? false)
        <x-wirechat::settings-footer x-data="wirechatNotificationPermission" x-show="available || blocked || install"
            x-on:focus.window="refresh" x-cloak>
            <p x-show="blocked" class="text-center text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('wirechat::chats.settings.notifications.blocked_browser') }}
            </p>
            <p x-show="install" class="text-center text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('wirechat::chats.settings.notifications.install_to_notify') }}
            </p>
            <x-wirechat::button full-width variant="secondary" dusk="settings-allow-browser-notifications" x-show="available"
                x-on:click="request" x-bind:aria-disabled="pending" icon="bell">
                {{ __('wirechat::chats.settings.notifications.allow_browser') }}
            </x-wirechat::button>
        </x-wirechat::settings-footer>
    @endif
</x-wirechat::settings-page>
