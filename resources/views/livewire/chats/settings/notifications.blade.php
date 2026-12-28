<x-wirechat::settings-page :title="__('wirechat::chats.settings.notifications.heading')" :title-id="'wc-title-'.$this->getId()"
    heading-dusk="settings-notifications-heading">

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
