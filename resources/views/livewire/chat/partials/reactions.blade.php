{{-- The reactions under a message; one the panel offers can be toggled. --}}
<fieldset dusk="message_reactions" wire:key="reactions-{{ $message->id }}"
    aria-label="{{ __('wirechat::chat.accessibility.emoji') }}"
    wire:loading.attr="disabled" wire:target="reactToMessage"
    @class(['flex min-w-0 flex-wrap gap-1', 'justify-end' => $belongsToAuth])>
    @foreach ($reactionGroups as ['emoji' => $emoji, 'reactions' => $reactions, 'reactedByAuth' => $reactedByAuth, 'reactorNames' => $reactorNames])
        <x-wirechat::button variant="plain" wire:key="reaction-{{ $message->id }}-{{ $emoji }}" data-wc-reaction="{{ $emoji }}"
            :wire:click="$canReactToMessage && in_array($emoji, $reactionEmojis, true) ? 'reactToMessage(messageToken($event), '.json_encode($emoji).')' : null"
            :disabled="! ($canReactToMessage && in_array($emoji, $reactionEmojis, true))"
            title="{{ $reactorNames }}"
            aria-label="{{ $emoji }} {{ $reactions->count() }} {{ $reactorNames }}"
            aria-pressed="{{ $reactedByAuth ? 'true' : 'false' }}"
            @class([
                'wc-shadow inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-sm',
                'border-primary-500 bg-primary-50 dark:bg-primary-950' => $reactedByAuth,
                'border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800' => ! $reactedByAuth,
            ])>
            <span>{{ $emoji }}</span>
            <span class="text-xs text-zinc-600 dark:text-zinc-400">{{ $reactions->count() }}</span>
        </x-wirechat::button>
    @endforeach
</fieldset>
