<div class="flex min-h-full flex-col bg-zinc-50 text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
    <x-wirechat::settings-header :title="__('wirechat::chats.settings.notifications.heading')" :title-id="'wc-title-'.$this->getId()"
        dusk="settings-notifications-heading" />

    <div class="divide-y divide-zinc-200 px-4 dark:divide-zinc-800">
        @foreach (['enabled', 'messages', 'groups', 'previews', 'sound'] as $key)
            <div wire:key="notification-{{ $key }}" @class(['flex items-center justify-between gap-4 py-4 text-left', 'opacity-50' => $key !== 'enabled' && ! $this->enabled])>
                <div class="min-w-0">
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                        {{ __('wirechat::chats.settings.notifications.options.'.$key.'.label') }}
                    </h3>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        {{ __('wirechat::chats.settings.notifications.options.'.$key.'.description') }}
                    </p>
                </div>
                <x-wirechat::switch :on="$this->{$key}"
                    :disabled="$key !== 'enabled' && ! $this->enabled"
                    :wire:click="'toggleNotificationSetting(\''.$key.'\')'"
                    wire:loading.attr="disabled" wire:target="toggleNotificationSetting"
                    dusk="settings-notifications-{{ $key }}-toggle"
                    aria-label="{{ __('wirechat::chats.settings.notifications.options.'.$key.'.label') }}"
                />
            </div>
        @endforeach
    </div>
</div>
