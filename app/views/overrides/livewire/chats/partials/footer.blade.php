@if ($viewerIdentity)
    <footer x-on:wc-profile-updated.window="$wire.$refresh()"
        class="wc-shadow-top shrink-0 border-t border-zinc-100 px-2 py-2 dark:border-zinc-800" dusk="signed-in-account">
        @if ($viewerIdentity['editor'])
            <x-wirechat::actions.open-chats-drawer :component="$viewerIdentity['editor']" :widget="$this->isWidget()" :panel="$this->panel">
                <x-wirechat::button variant="plain" dusk="signed-in-account-profile"
                    class="flex w-full items-center gap-3 rounded-xl px-2 py-1.5 text-left transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                    @include('app::settings.viewer-identity')
                    <x-wirechat::icons.chevron-right class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />
                </x-wirechat::button>
            </x-wirechat::actions.open-chats-drawer>
        @else
            <div class="flex items-center gap-3 px-2 py-1.5">
                @include('app::settings.viewer-identity')
            </div>
        @endif
        @if ($viewerIdentity['admin'])
            <x-wirechat::link :href="$viewerIdentity['admin']" dusk="admin-link" icon="shield"
                class="mt-1 flex items-center justify-center rounded-xl px-2 py-2 text-sm font-medium text-zinc-600 transition-colors hover:bg-zinc-50 dark:text-zinc-300 dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                {{ __('account::admin.link') }}
            </x-wirechat::link>
        @endif
    </footer>
@endif
