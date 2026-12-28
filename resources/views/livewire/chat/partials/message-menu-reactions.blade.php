@if ($canReactToMessage)
    <fieldset dusk="message_reaction_picker" aria-label="{{ __('wirechat::chat.accessibility.emoji') }}"
        wire:loading.attr="disabled" wire:target="reactToMessage"
        @class(['wc-reaction-picker grid min-w-0 border-b border-zinc-200 pb-1 dark:border-zinc-700', 'grid-cols-7' => $hasMoreReactions, 'grid-cols-6' => ! $hasMoreReactions])>
        @foreach ($reactionOptions as ['emoji' => $emoji, 'label' => $reactionLabel])
            <x-wirechat::button variant="plain" wire:click="reactToMessage(messageToken($event), {{ json_encode($emoji) }})"
                aria-label="{{ $reactionLabel }}">{{ $emoji }}</x-wirechat::button>
        @endforeach
        @if ($hasMoreReactions)
            <x-wirechat::button variant="plain" dusk="more_reactions" x-on:click="moreReactions($event)" icon="plus" icon-class="me-0!"
                aria-label="{{ __('wirechat::chat.reactions.more') }}" title="{{ __('wirechat::chat.reactions.more') }}" class="text-zinc-500 dark:text-zinc-400"></x-wirechat::button>
        @endif
    </fieldset>
@endif

@if ($canSeeReactors)
    <x-wirechat::dropdown-item dusk="reactors_button" x-on:click="showReactors($event)">
        <x-wirechat::glyph name="smile" />
        @lang('wirechat::chat.reactions.title')
    </x-wirechat::dropdown-item>
@endif
