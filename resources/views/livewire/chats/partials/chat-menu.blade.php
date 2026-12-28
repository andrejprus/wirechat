{{-- One menu for every row and for the open chat. It lives in the body, so it
     also opens where the list itself is hidden, as on a phone. --}}
<div x-data="wirechatChatMenu" data-wc-chat-menu-owner="{{ $this->wirechatElementId('chat-menu') }}"
    data-panel="{{ $this->panel()->getId() }}" data-widget="{{ $this->isWidget() ? '1' : '0' }}">
    <template x-teleport="body">
        <div data-wc-chat-menu="{{ $this->wirechatElementId('chat-menu') }}" role="menu" tabindex="-1" dusk="chat-menu"
            aria-label="{{ __('wirechat::chat.accessibility.chat_options') }}" style="display: none"
            x-on:keydown="walk($event)"
            class="wc-popup wc-gradient-surface z-50 w-max min-w-52 max-w-[calc(100vw-1rem)] rounded-xl border border-zinc-200 bg-white p-1 wc-shadow-raised dark:border-zinc-700 dark:bg-zinc-900">
            <div x-show="! confirming" class="flex flex-col">
                @foreach (['open' => 'chat_menu.open', 'read' => 'chat_menu.read', 'unread' => 'chat_menu.unread', 'search' => 'search.title', 'info' => 'chat_menu.info'] as $action => $label)
                    {{-- A panel without search says nothing about searching. --}}
                    @continue($action === 'search' && ! $this->panel()->hasMessageSearch())
                    <x-wirechat::chat-menu-item dusk="chat-menu-{{ $action }}" x-show="has('{{ $action }}')" x-on:click="run('{{ $action }}')" :icon="$action">{{ __('wirechat::chat.'.$label) }}</x-wirechat::chat-menu-item>
                @endforeach
                <x-wirechat::chat-menu-item dusk="chat-menu-noreply" x-show="has('noreply')" x-on:click="run('noreply')" icon="check">{{ __('wirechat::chat.chat_menu.no_reply') }}</x-wirechat::chat-menu-item>
                <x-wirechat::chat-menu-item dusk="chat-menu-mute" x-show="has('mute')" x-on:click="ask('mute')" icon="bell-off">{{ __('wirechat::chat.mute.mute') }}</x-wirechat::chat-menu-item>
                <x-wirechat::chat-menu-item dusk="chat-menu-unmute" x-show="has('unmute')" x-on:click="run('unmute')" icon="bell">{{ __('wirechat::chat.mute.unmute') }}</x-wirechat::chat-menu-item>
                <x-wirechat::chat-menu-item dusk="chat-menu-lists" x-show="has('lists')" x-on:click="ask('lists')" icon="list">{{ __('wirechat::lists.add_to_list') }}</x-wirechat::chat-menu-item>
                <x-wirechat::chat-menu-item dusk="chat-menu-archive" x-show="has('archive')" x-on:click="run('archive')" icon="archive">{{ __('wirechat::lists.archive_chat') }}</x-wirechat::chat-menu-item>
                <x-wirechat::chat-menu-item dusk="chat-menu-unarchive" x-show="has('unarchive')" x-on:click="run('unarchive')" icon="unarchive">{{ __('wirechat::lists.unarchive_chat') }}</x-wirechat::chat-menu-item>
                <x-wirechat::chat-menu-item dusk="chat-menu-lock" x-show="has('lock')" x-on:click="run('lock')" icon="lock">{{ __('wirechat::chat_lock.lock_now') }}</x-wirechat::chat-menu-item>
                <x-wirechat::chat-menu-item dusk="chat-menu-pin" x-show="has('pin')" x-on:click="run('pin')" icon="lock">{{ __('wirechat::chat_lock.title') }}</x-wirechat::chat-menu-item>
                @foreach (['clear' => 'actions.clear_chat.label', 'delete' => 'actions.delete_chat.label', 'leave' => 'actions.exit_group.label'] as $action => $label)
                    <x-wirechat::chat-menu-item dusk="chat-menu-{{ $action }}" x-show="has('{{ $action }}')" x-on:click="ask('{{ $action }}')" :icon="$action" :danger="true">{{ __('wirechat::chat.'.$label) }}</x-wirechat::chat-menu-item>
                @endforeach
            </div>

            <div x-show="confirming === 'lists'" class="flex max-h-[60vh] w-64 flex-col overflow-y-auto">
                <template x-for="list in lists" x-bind:key="list.id">
                    <x-wirechat::button variant="plain" role="menuitemcheckbox" x-bind:aria-checked="list.in" x-on:click="toggleList(list)"
                        x-bind:class="{ 'ps-7': list.depth === 2, 'ps-12': list.depth === 3 }" class="wc-dropdown-item min-h-10 pointer-coarse:min-h-11">
                        <span x-show="list.icon" class="w-4 shrink-0 text-center leading-none" aria-hidden="true" x-text="list.icon"></span>
                        <span x-show="!list.icon" class="shrink-0"><x-wirechat::glyph name="list" bare class="size-4 text-sky-600 dark:text-sky-400" /></span>
                        <span class="min-w-0 flex-1 truncate text-start" dir="auto" x-text="list.name"></span>
                        <span x-show="list.in" class="text-emerald-600 dark:text-emerald-400"><x-wirechat::glyph name="check" bare class="size-4" /></span>
                    </x-wirechat::button>
                </template>
                <x-wirechat::chat-menu-item x-on:click="close()" icon="x">{{ __('wirechat::chat.chat_menu.cancel') }}</x-wirechat::chat-menu-item>
            </div>

            <div x-show="confirming === 'mute'" class="flex w-64 flex-col">
                <p x-show="has('mentions')" class="px-2 py-2 text-sm text-zinc-700 dark:text-zinc-200">{{ __('wirechat::chat.mute.mentions') }}</p>
                @foreach ($muteDurations as $duration)
                    <x-wirechat::chat-menu-item dusk="chat-menu-mute-{{ $duration }}" x-on:click="run('mute', '{{ $duration }}')" icon="bell-off">{{ __('wirechat::chat.mute.'.$duration) }}</x-wirechat::chat-menu-item>
                @endforeach
                <x-wirechat::chat-menu-item x-on:click="close()" icon="x">{{ __('wirechat::chat.chat_menu.cancel') }}</x-wirechat::chat-menu-item>
            </div>

            @foreach (['clear' => ['actions.clear_chat.confirmation_message', 'actions.clear_chat.label'], 'delete' => ['actions.delete_chat.confirmation_message', 'actions.delete_chat.label'], 'leave' => ['actions.exit_group.confirmation_message', 'actions.exit_group.label']] as $action => [$question, $label])
                <div x-show="confirming === '{{ $action }}'" class="flex w-64 flex-col">
                    <p class="px-2 py-2 text-sm text-zinc-700 dark:text-zinc-200">{{ __('wirechat::chat.'.$question) }}</p>
                    <x-wirechat::chat-menu-item x-on:click="close()" icon="x">{{ __('wirechat::chat.chat_menu.cancel') }}</x-wirechat::chat-menu-item>
                    <x-wirechat::chat-menu-item dusk="chat-menu-confirm-{{ $action }}" x-on:click="run('{{ $action }}')" :icon="$action" :danger="true">{{ __('wirechat::chat.'.$label) }}</x-wirechat::chat-menu-item>
                </div>
            @endforeach
        </div>
    </template>
</div>
