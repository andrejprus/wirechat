<div class="wc-settings-page">
    <x-wirechat::settings-header :title="__('wirechat::chats.settings.security_privacy.heading')" :title-id="'wc-title-'.$this->getId()" icon="shield"
        dusk="settings-security-privacy-heading" />

    <div class="wc-settings-body space-y-6 pt-2">
        @if ($hasPrivacy)
            @include('wirechat::livewire.chats.settings.partials.privacy')
        @else
            <section class="space-y-3 text-left" aria-labelledby="{{ $this->wirechatElementId('settings-security-privacy-groups-heading') }}">
                <div class="px-3">
                    <h3 id="{{ $this->wirechatElementId('settings-security-privacy-groups-heading') }}" class="flex items-center gap-2 text-sm font-semibold" dusk="settings-security-privacy-groups-heading">
                        <x-wirechat::settings-icon name="add-me" class="size-4!" />
                        {{ __('wirechat::chats.settings.security_privacy.groups.heading') }}
                    </h3>
                    <p class="mt-1 text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">
                        {{ __('wirechat::chats.settings.security_privacy.options.groups.description') }}
                    </p>
                </div>
                <div class="wc-settings-group">
                    <label data-wc-setting="add-me" tabindex="-1" class="wc-settings-row cursor-pointer">
                        <span class="wc-settings-symbol bg-emerald-600"><x-wirechat::settings-icon name="add-me" /></span>
                        <span class="min-w-0 flex-1">
                            {{ __('wirechat::chats.settings.security_privacy.groups.options.add_me.label') }}
                            <small id="wc-{{ $this->getId() }}-add-me">
                                {{ __('wirechat::chats.settings.security_privacy.groups.options.add_me.description', ['app' => $appName]) }}
                            </small>
                        </span>
                        <x-wirechat::switch :on="$groupsCanAddMe"
                            wire:click="toggleGroupsCanAddMe"
                            wire:loading.attr="disabled" wire:target="toggleGroupsCanAddMe"
                            dusk="settings-security-privacy-groups-add-me-toggle"
                            aria-describedby="wc-{{ $this->getId() }}-add-me"
                            aria-label="{{ __('wirechat::chats.settings.security_privacy.groups.options.add_me.label') }}"
                        />
                    </label>
                </div>
            </section>
        @endif

        @if ($hasPresence)
            @include('wirechat::livewire.chats.settings.partials.last-seen')
        @endif

        <section class="space-y-3 text-left" aria-labelledby="{{ $this->wirechatElementId('settings-security-privacy-read-receipts-heading') }}">
            <h3 id="{{ $this->wirechatElementId('settings-security-privacy-read-receipts-heading') }}" class="flex items-center gap-2 px-3 text-sm font-semibold" dusk="settings-security-privacy-read-receipts-heading">
                <x-wirechat::settings-icon name="read-receipts" class="size-4!" />
                {{ __('wirechat::chats.settings.security_privacy.read_receipts.heading') }}
            </h3>
            <div class="wc-settings-group">
                <label data-wc-setting="read-receipts" tabindex="-1" class="wc-settings-row cursor-pointer">
                    <span class="wc-settings-symbol bg-sky-600"><x-wirechat::settings-icon name="read-receipts" /></span>
                    <span class="min-w-0 flex-1">
                        {{ __('wirechat::chats.settings.security_privacy.read_receipts.options.share.label') }}
                        <small id="wc-{{ $this->getId() }}-read-receipts">
                            {{ __('wirechat::chats.settings.security_privacy.read_receipts.options.share.description', ['app' => $appName]) }}
                        </small>
                    </span>
                    <x-wirechat::switch :on="$readReceipts"
                        wire:click="toggleReadReceipts"
                        wire:loading.attr="disabled" wire:target="toggleReadReceipts"
                        dusk="settings-security-privacy-read-receipts-toggle"
                        aria-describedby="wc-{{ $this->getId() }}-read-receipts"
                        aria-label="{{ __('wirechat::chats.settings.security_privacy.read_receipts.options.share.label') }}"
                    />
                </label>
            </div>
        </section>
    </div>
</div>
