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

        <div class="wc-settings-group">
            <x-wirechat::label data-wc-setting="content" tabindex="-1"
                @class(['wc-settings-row flex-wrap', 'opacity-50' => ! $this->enabled])>
                <span class="min-w-0 flex-1">
                    {{ __('wirechat::chats.settings.notifications.content.label') }}
                    <small id="wc-{{ $this->getId() }}-content">
                        {{ __('wirechat::chats.settings.notifications.content.'.($content === 'hidden' ? 'hidden_hint' : 'description')) }}
                    </small>
                </span>
                <x-wirechat::select dusk="settings-notifications-content" :disabled="! $this->enabled"
                    wire:change="setNotificationContent($event.target.value)"
                    wire:loading.attr="disabled" wire:target="setNotificationContent"
                    aria-describedby="wc-{{ $this->getId() }}-content"
                    class="min-h-11 w-full rounded-lg border border-zinc-200 bg-white p-2 text-base outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
                    @foreach ($contentChoices as $choice)
                        <option value="{{ $choice }}" wire:key="content-{{ $choice }}" @selected($content === $choice)>
                            {{ __('wirechat::chats.settings.notifications.content.'.$choice) }}
                        </option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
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
