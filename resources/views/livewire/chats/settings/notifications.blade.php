<div class="wc-settings-page">
    <x-wirechat::settings-header :title="__('wirechat::chats.settings.notifications.heading')" :title-id="'wc-title-'.$this->getId()"
        dusk="settings-notifications-heading" />

    <div class="wc-settings-body space-y-4">
        @foreach ([['enabled'], ['messages', 'groups'], ['previews', 'sound']] as $group)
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

        @if ($offerBrowserNotifications ?? false)
            <x-wirechat::button full-width variant="secondary" dusk="settings-allow-browser-notifications"
                x-data="wirechatNotificationPermission" x-show="available" x-cloak
                x-on:focus.window="refresh" x-on:click="request" x-bind:aria-disabled="pending">
                <x-wirechat::glyph name="bell" />
                {{ __('wirechat::chats.settings.notifications.allow_browser') }}
            </x-wirechat::button>
        @endif
    </div>
</div>
