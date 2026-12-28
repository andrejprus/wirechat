<x-wirechat::settings-page x-data="wirechatPrivacy" x-on:keydown.escape="closeLayer($event)"
    x-on:wc-setting-focus="reveal($event)" :title="__('wirechat::chats.settings.security_privacy.heading')"
    :title-id="'wc-title-'.$this->getId()" heading-dusk="settings-security-privacy-heading">

    <div class="wc-settings-body space-y-4">
        @if ($hasPrivacy)
            <div class="wc-settings-group divide-y divide-zinc-100 dark:divide-zinc-800">
                <x-wirechat::settings-disclosure name="blocked" icon="blocked" :title="__('wirechat::privacy.blocked.heading')"
                    :value="$blockedCount > 0 ? (string) $blockedCount : __('wirechat::privacy.none')"
                    :id="$this->wirechatElementId('settings-blocked')" dusk="settings-blocked">
                    @include('wirechat::livewire.chats.settings.partials.blocked-panel')
                </x-wirechat::settings-disclosure>
            </div>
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
                    <x-wirechat::label data-wc-setting="add-me" tabindex="-1" class="wc-settings-row cursor-pointer">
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
                    </x-wirechat::label>
                </div>
            </section>
        @endif

        @foreach ($privacySections as $section => $rows)
            <section wire:key="privacy-section-{{ $section }}" aria-labelledby="{{ $this->wirechatElementId('settings-section-'.$section) }}">
                <h3 id="{{ $this->wirechatElementId('settings-section-'.$section) }}" class="wc-settings-label">
                    {{ __('wirechat::privacy.sections.'.$section) }}
                </h3>
                <div class="wc-settings-group divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($rows as $row)
                        <x-wirechat::settings-disclosure :name="$row['key']" :icon="$row['anchor']" :title="__($row['title'])" :value="$row['value']"
                            :id="$this->wirechatElementId('settings-'.$row['key'])" wire:key="privacy-row-{{ $row['key'] }}"
                            :dusk="$row['key'] === 'last-seen' ? 'settings-last-seen' : 'settings-privacy-'.$row['key']">
                            @if ($row['key'] === 'last-seen')
                                @include('wirechat::livewire.chats.settings.partials.last-seen-panel')
                            @else
                                @include('wirechat::livewire.chats.settings.partials.rule-panel', ['setting' => $row['key'], 'rule' => $privacyRules[$row['key']]])
                            @endif
                        </x-wirechat::settings-disclosure>
                    @endforeach
                </div>
            </section>
        @endforeach

        <section class="space-y-3 text-left" aria-labelledby="{{ $this->wirechatElementId('settings-security-privacy-read-receipts-heading') }}">
            <h3 id="{{ $this->wirechatElementId('settings-security-privacy-read-receipts-heading') }}" class="flex items-center gap-2 px-3 text-sm font-semibold" dusk="settings-security-privacy-read-receipts-heading">
                <x-wirechat::settings-icon name="read-receipts" class="size-4!" />
                {{ __('wirechat::chats.settings.security_privacy.read_receipts.heading') }}
            </h3>
            <div class="wc-settings-group">
                <x-wirechat::label data-wc-setting="read-receipts" tabindex="-1" class="wc-settings-row cursor-pointer">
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
                </x-wirechat::label>
            </div>
        </section>

        @if ($showsTypingIndicator)
            <section class="space-y-3 text-left" aria-labelledby="{{ $this->wirechatElementId('settings-security-privacy-typing-heading') }}">
                <h3 id="{{ $this->wirechatElementId('settings-security-privacy-typing-heading') }}" class="flex items-center gap-2 px-3 text-sm font-semibold" dusk="settings-security-privacy-typing-heading">
                    <x-wirechat::settings-icon name="typing-indicator" class="size-4!" />
                    {{ __('wirechat::chats.settings.security_privacy.typing_indicator.heading') }}
                </h3>
                <div class="wc-settings-group">
                    <x-wirechat::label data-wc-setting="typing-indicator" tabindex="-1" class="wc-settings-row cursor-pointer">
                        <span class="wc-settings-symbol bg-violet-600"><x-wirechat::settings-icon name="typing-indicator" /></span>
                        <span class="min-w-0 flex-1">
                            {{ __('wirechat::chats.settings.security_privacy.typing_indicator.options.share.label') }}
                            <small id="wc-{{ $this->getId() }}-typing-indicator">
                                {{ __('wirechat::chats.settings.security_privacy.typing_indicator.options.share.description') }}
                            </small>
                        </span>
                        <x-wirechat::switch :on="$typingIndicator"
                            wire:click="toggleTypingIndicator"
                            wire:loading.attr="disabled" wire:target="toggleTypingIndicator"
                            dusk="settings-security-privacy-typing-indicator-toggle"
                            aria-describedby="wc-{{ $this->getId() }}-typing-indicator"
                            aria-label="{{ __('wirechat::chats.settings.security_privacy.typing_indicator.options.share.label') }}"
                        />
                    </x-wirechat::label>
                </div>
            </section>
        @endif

        {{-- Nothing by default. A host can add switches of its own. --}}
        @includeIf('wirechat::livewire.chats.settings.partials.security-privacy-extra')

        @isset ($securityFooterComponent)
            @livewire($securityFooterComponent, ['panel' => $this->panel], key('wc-security-footer-'.$this->getId()))
        @endisset
    </div>

    <div role="status" data-wc-notice class="shrink-0 px-4 text-center text-[13px] font-semibold">
        <p x-show="notice === 'saved'" style="display: none;" class="py-2 text-emerald-700 dark:text-emerald-400" wire:ignore.self>
            {{ __('wirechat::privacy.saved') }}
        </p>
        <x-wirechat::field-error x-show="notice === 'failed'" style="display: none;" class="py-2" wire:ignore.self>
            {{ __('wirechat::privacy.save_failed') }}
        </x-wirechat::field-error>
    </div>
</x-wirechat::settings-page>
