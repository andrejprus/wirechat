<div class="flex min-h-full flex-col bg-zinc-50 text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
    <x-wirechat::settings-header :title="__('wirechat::chats.settings.security_privacy.heading')" :title-id="'wc-title-'.$this->getId()"
        dusk="settings-security-privacy-heading" />

    <main class="flex-1 overflow-y-auto px-4 py-5">
        <section class="space-y-3 text-left" aria-labelledby="settings-security-privacy-groups-heading">
            <div class="space-y-1">
                <h3 id="settings-security-privacy-groups-heading" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100" dusk="settings-security-privacy-groups-heading">
                    {{ __('wirechat::chats.settings.security_privacy.groups.heading') }}
                </h3>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('wirechat::chats.settings.security_privacy.options.groups.description') }}
                </p>
            </div>

            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                <div class="flex items-center justify-between gap-4 py-4 text-left">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">
                            {{ __('wirechat::chats.settings.security_privacy.groups.options.add_me.label') }}
                        </p>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                            {{ __('wirechat::chats.settings.security_privacy.groups.options.add_me.description', ['app' => $appName]) }}
                        </p>
                    </div>
                    <x-wirechat::switch :on="$groupsCanAddMe"
                        wire:click="toggleGroupsCanAddMe"
                        wire:loading.attr="disabled" wire:target="toggleGroupsCanAddMe"
                        dusk="settings-security-privacy-groups-add-me-toggle"
                        aria-label="{{ __('wirechat::chats.settings.security_privacy.groups.options.add_me.label') }}"
                    />
                </div>
            </div>
        </section>

        <section class="mt-7 space-y-3 text-left" aria-labelledby="settings-security-privacy-read-receipts-heading">
            <h3 id="settings-security-privacy-read-receipts-heading" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100" dusk="settings-security-privacy-read-receipts-heading">
                {{ __('wirechat::chats.settings.security_privacy.read_receipts.heading') }}
            </h3>

            <div class="flex items-center justify-between gap-4 py-4 text-left">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">
                        {{ __('wirechat::chats.settings.security_privacy.read_receipts.options.share.label') }}
                    </p>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        {{ __('wirechat::chats.settings.security_privacy.read_receipts.options.share.description', ['app' => $appName]) }}
                    </p>
                </div>
                <x-wirechat::switch :on="$readReceipts"
                    wire:click="toggleReadReceipts"
                    wire:loading.attr="disabled" wire:target="toggleReadReceipts"
                    dusk="settings-security-privacy-read-receipts-toggle"
                    aria-label="{{ __('wirechat::chats.settings.security_privacy.read_receipts.options.share.label') }}"
                />
            </div>
        </section>
    </main>
</div>
