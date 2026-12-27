{{-- One menu for every row and for the open chat. It lives in the body, so it
     also opens where the list itself is hidden, as on a phone. --}}
<div x-data="wirechatChatMenu" data-wc-chat-menu-owner="{{ $this->wirechatElementId('chat-menu') }}">
    <template x-teleport="body">
        <div data-wc-chat-menu="{{ $this->wirechatElementId('chat-menu') }}" role="menu" tabindex="-1" dusk="chat-menu"
            aria-label="{{ __('wirechat::chat.accessibility.chat_options') }}" style="display: none"
            x-on:keydown="walk($event)"
            class="wc-gradient-surface z-50 w-max min-w-52 max-w-[calc(100vw-1rem)] rounded-xl border border-zinc-200 bg-white p-1 wc-shadow-raised dark:border-zinc-700 dark:bg-zinc-900">
            <div x-show="! confirming" class="flex flex-col">
                @foreach (['open' => 'chat_menu.open', 'read' => 'chat_menu.read', 'search' => 'search.title', 'info' => 'chat_menu.info'] as $action => $label)
                    {{-- A panel without search says nothing about searching. --}}
                    @continue($action === 'search' && ! $this->panel()->hasMessageSearch())
                    <x-wirechat::button variant="plain" role="menuitem" dusk="chat-menu-{{ $action }}" x-show="has('{{ $action }}')" x-on:click="run('{{ $action }}')"
                        class="wc-dropdown-item min-h-10 pointer-coarse:min-h-11" :icon="$action" icon-class="me-0!">{{ __('wirechat::chat.'.$label) }}</x-wirechat::button>
                @endforeach
                <x-wirechat::button variant="plain" role="menuitem" dusk="chat-menu-mute" x-show="has('mute')" x-on:click="ask('mute')"
                    class="wc-dropdown-item min-h-10 pointer-coarse:min-h-11" icon="bell-off" icon-class="me-0!">{{ __('wirechat::chat.mute.mute') }}</x-wirechat::button>
                <x-wirechat::button variant="plain" role="menuitem" dusk="chat-menu-unmute" x-show="has('unmute')" x-on:click="run('unmute')"
                    class="wc-dropdown-item min-h-10 pointer-coarse:min-h-11" icon="bell" icon-class="me-0!">{{ __('wirechat::chat.mute.unmute') }}</x-wirechat::button>
                @foreach (['clear' => 'actions.clear_chat.label', 'delete' => 'actions.delete_chat.label', 'leave' => 'actions.exit_group.label'] as $action => $label)
                    <x-wirechat::button variant="plain" role="menuitem" dusk="chat-menu-{{ $action }}" x-show="has('{{ $action }}')" x-on:click="ask('{{ $action }}')"
                        class="wc-dropdown-item min-h-10 pointer-coarse:min-h-11 !text-red-700 dark:!text-red-400" :icon="$action" icon-class="me-0!">{{ __('wirechat::chat.'.$label) }}</x-wirechat::button>
                @endforeach
            </div>

            <div x-show="confirming === 'mute'" class="flex w-64 flex-col">
                <p x-show="has('mentions')" class="px-2 py-2 text-sm text-zinc-700 dark:text-zinc-200">{{ __('wirechat::chat.mute.mentions') }}</p>
                @foreach ($muteDurations as $duration)
                    <x-wirechat::button variant="plain" role="menuitem" dusk="chat-menu-mute-{{ $duration }}" x-on:click="run('mute', '{{ $duration }}')"
                        class="wc-dropdown-item min-h-10 pointer-coarse:min-h-11" icon="bell-off" icon-class="me-0!">{{ __('wirechat::chat.mute.'.$duration) }}</x-wirechat::button>
                @endforeach
                <x-wirechat::button variant="plain" role="menuitem" x-on:click="close()"
                    class="wc-dropdown-item min-h-10 pointer-coarse:min-h-11" icon="x" icon-class="me-0!">{{ __('wirechat::chat.chat_menu.cancel') }}</x-wirechat::button>
            </div>

            @foreach (['clear' => ['actions.clear_chat.confirmation_message', 'actions.clear_chat.label'], 'delete' => ['actions.delete_chat.confirmation_message', 'actions.delete_chat.label'], 'leave' => ['actions.exit_group.confirmation_message', 'actions.exit_group.label']] as $action => [$question, $label])
                <div x-show="confirming === '{{ $action }}'" class="flex w-64 flex-col">
                    <p class="px-2 py-2 text-sm text-zinc-700 dark:text-zinc-200">{{ __('wirechat::chat.'.$question) }}</p>
                    <x-wirechat::button variant="plain" role="menuitem" x-on:click="close()"
                        class="wc-dropdown-item min-h-10 pointer-coarse:min-h-11" icon="x" icon-class="me-0!">{{ __('wirechat::chat.chat_menu.cancel') }}</x-wirechat::button>
                    <x-wirechat::button variant="plain" role="menuitem" dusk="chat-menu-confirm-{{ $action }}" x-on:click="run('{{ $action }}')"
                        class="wc-dropdown-item min-h-10 pointer-coarse:min-h-11 !text-red-700 dark:!text-red-400" :icon="$action" icon-class="me-0!">{{ __('wirechat::chat.'.$label) }}</x-wirechat::button>
                </div>
            @endforeach
        </div>
    </template>
</div>
