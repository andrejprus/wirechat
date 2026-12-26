@use('Wirechat\Wirechat\Helpers\Helper')
@use('Wirechat\Wirechat\Facades\Wirechat')

<div x-data="{
    accessDenied: false,
    initializing: true,
    initialTimer: null,
    initialFrame: null,
    conversationId:@js($conversation->id),
    loadEmojiPicker() {
        // An application may bundle emoji-picker-element itself; then nothing is loaded here.
        if (!window.customElements.get('emoji-picker') && !document.head.querySelector('script[data-wirechat-emoji-picker]')) {
            let script = document.createElement('script');
            script.type = 'module';
            script.async = true; // Load asynchronously
            script.dataset.wirechatEmojiPicker = '';
            script.src = @js(asset('vendor/wirechat/emoji/picker.js'));
            document.head.appendChild(script);
        }
    },
    stopRealtimeSync: null,
    startRealtimeSync() {
        this.stopRealtimeSync?.();
        const connector = window.Echo?.connector;
        const connection = connector?.pusher?.connection;
        let timer;

        const schedule = () => {
            clearTimeout(timer);
            if (document.visibilityState !== 'visible') return;

            timer = setTimeout(() => {
                if (document.visibilityState === 'visible' && this.$el.isConnected) this.$wire.resyncConversation();
            }, 250);
        };

        let stopConnectionListener;

        if (typeof connector?.onConnectionChange === 'function') {
            stopConnectionListener = connector.onConnectionChange(status => {
                if (status === 'connected') schedule();
            });
        } else if (connection) {
            connection.bind('connected', schedule);
            stopConnectionListener = () => connection.unbind('connected', schedule);
        }

        window.addEventListener('online', schedule);
        document.addEventListener('visibilitychange', schedule);

        this.stopRealtimeSync = () => {
            stopConnectionListener?.();
            window.removeEventListener('online', schedule);
            document.removeEventListener('visibilitychange', schedule);
            clearTimeout(timer);
        };
    },
    destroy() {
        clearTimeout(this.initialTimer);
        cancelAnimationFrame(this.initialFrame);
        this.stopRealtimeSync?.();
        this.stopRealtimeSync = null;
    },
    get isWidget() {

        return $wire.widget == true;
    }
}"

 x-init="
    @if($this->panel()->hasBroadcasting())
        startRealtimeSync();
    @endif

    initialTimer = setTimeout(() => {
        initialFrame = requestAnimationFrame(() => {
            if (!$el.isConnected) return;
            initializing = false;
            $wire.dispatch('focus-input-field');
            @if($hasEmojiPicker)
            loadEmojiPicker();
            @endif
            {{-- if (isWidget) { --}}
                //NotifyListeners about chat opened
                $wire.dispatch('chat-opened',{conversation:conversationId});
            {{-- } --}}
        });

    }, 120);



"
    @wc-panel-denied.window="if ($event.detail?.panel === $wire.panel && $event.detail?.viewer === $wire.wirechatViewer) accessDenied = true"
    x-show.important="!accessDenied" class="{{ trim('w-full transition wc-scrollbar-theme bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] overflow-hidden h-full relative '.$this->getUiClass()) }}"
    style="{{ trim(implode(' ', array_filter(['contain:content;', $this->getUiStyles()]))) }}">

    {{-- Inside the root element: anything before it confuses Livewire when the chat is a child. --}}
    @include('wirechat::livewire.recheck-access')

@if($hasEmojiPicker)
@assets
    <style>
        emoji-picker {
            width: 100% !important;
            height: 100%;
        }

        /* Emoji picker configuration */
        emoji-picker {
            --background: none !important;
            --border-radius: 12px;
            --input-border-color: rgb(229 229 229);
            --input-padding: 0.45rem;
            --outline-color: none;
            --outline-size: 1px;
            --num-columns: 8;
            /* Mobile-first default */
            --emoji-padding: 0.7rem;
            --emoji-size: 1.5rem;
            /* Smaller size for mobile */
            --border-color: none;
            --indicator-color: #9ca3af;
        }


        @media screen and (min-width: 600px) {
            emoji-picker {
                --num-columns: 10;
                /* Increase columns for larger screens */
                --emoji-size: 1.8rem;
                /* Larger size for desktop */
            }
        }

        @media screen and (min-width: 900px) {
            emoji-picker {
                --num-columns: 16;
                /* Increase columns for larger screens */
                --emoji-size: 1.9rem;
                /* Larger size for desktop */
            }
        }
        /* Dark mode using prefers-color-scheme */
        @media (prefers-color-scheme: dark) {
            emoji-picker {
                --background: none !important;
                --input-border-color: var(--wc-dark-border);
                --outline-color: none;
                --outline-size: 1px;
                --border-color: none;
                --input-font-color: white;
                --indicator-color: var(--wc-dark-accent);
                --button-hover-background: var(--wc-dark-accent);
            }
        }


        /* Ensure dark mode takes precedence */
        .dark emoji-picker {
            --background: none !important;
            --input-border-color: var(--wc-dark-border);
            --outline-color: none;
            --outline-size: 1px;
            --border-color: none;
            --input-font-color: white;
            --indicator-color: var(--wc-dark-accent);
            --button-hover-background: var(--wc-dark-accent);
        }
    </style>

@endassets
@endif

    <div class=" flex flex-col  grow h-full   relative ">
        {{-- ---------- --}}
        {{-- --Header-- --}}
        {{-- ---------- --}}
        @include('wirechat::livewire.chat.partials.header', [ 'conversation' => $conversation, 'receiver' => $receiver])
        {{-- ---------- --}}
        {{-- -Body----- --}}
        {{-- ---------- --}}
        @include('wirechat::livewire.chat.partials.body', [ 'conversation' => $conversation, 'authParticipant' => $authParticipant, 'loadedMessages' => $loadedMessages, 'isPrivate' => $conversation->isPrivate(), 'isGroup' => $conversation->isGroup(), 'receiver' => $receiver])
        {{-- ---------- --}}
        {{-- -Footer--- --}}
        {{-- ---------- --}}
        @include('wirechat::livewire.chat.partials.footer', [ 'conversation' => $conversation, 'authParticipant' => $authParticipant, 'media' => $media, 'files' => $files, 'replyMessage' => $replyMessage])

    </div>
    {{-- Widget mode keeps a single shared drawer in the widget shell so chat refreshes do not tear it down. --}}
    @unless($this->isWidget())
        {{-- Without its own key Livewire derives one from the wire:key of the messages above, and a new message would remount the drawer, closing it. --}}
        <livewire:wirechat.chat.drawer :panel="$this->panel" wire:key="chat-drawer" />
    @endunless

    <x-wirechat::live class="!top-16" :config="$this->liveUpdatesConfig()" />

    @script

    <script>
      {{-- These are handing in the public/wirechat/js/sw.js--}}
        {{-- Runs right away: after wire:navigate or a later widget open, window "load" has already fired. --}}
        navigator.serviceWorker?.controller?.postMessage({
            type: 'REGISTER_CHAT',
            tag: @js($this->panel()->getId().'-wirechat-tab')
        });

    </script>
    @endscript
</div>
