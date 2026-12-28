{{-- The entries of a message's menu, or its only action. --}}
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

@if ($canCopyMessage)
    <x-wirechat::actions.copy
        x-on:click="open = false"
        :value="$message->body"
        :success-message="__('wirechat::chat.actions.copy_message.success_message')"
        :prompt-message="__('wirechat::chat.actions.copy_message.prompt')">
        <x-wirechat::dropdown-item dusk="copy_message_button">
            <x-wirechat::glyph name="copy" />
            @lang('wirechat::chat.actions.copy_message.label')
        </x-wirechat::dropdown-item>
    </x-wirechat::actions.copy>
@endif

@if ($opensAttachment)
    <x-wirechat::dropdown-item dusk="open_attachment_button"
        :data-wc-view="$attachment->isVideoMessage() ? false : $attachment->getKey()"
        :data-wc-view-src="$attachment->isVideoMessage() ? $attachment->url : false">
        <x-wirechat::glyph name="open" />
        @lang('wirechat::media.open')
    </x-wirechat::dropdown-item>
@endif

@if ($canDownloadAttachment)
    <x-wirechat::dropdown-item dusk="download_attachment_button" wire:click="downloadMessageAttachment(messageToken($event))">
        <x-wirechat::glyph name="download" />
        @lang('wirechat::chat.actions.download_attachment.label')
    </x-wirechat::dropdown-item>
@endif

@if ($canEditMessage)
    <x-wirechat::dropdown-item dusk="edit_message_button" wire:click="startEditingMessage(messageToken($event))">
        <x-wirechat::glyph name="edit" />
        @lang('wirechat::chat.actions.edit_message.label')
    </x-wirechat::dropdown-item>
@endif

@if ($usesDeleteDialog && ($canDeleteMessageForEveryone || $canDeleteMessageForMe))
    <x-wirechat::dropdown-item dusk="delete_message" x-on:click="askToDelete($event)" :data-wc-delete-everyone="$canDeleteMessageForEveryone ? '1' : '0'">
        <x-wirechat::glyph name="trash" />
        @lang('wirechat::chat.actions.delete_message.label')
    </x-wirechat::dropdown-item>
@endif

@if ($canDeleteMessageForEveryone && ! $usesDeleteDialog)
    <x-wirechat::dropdown-item dusk="delete_message_for_everyone" data-wc-danger wire:click="deleteForEveryone(messageToken($event))" wire:confirm="{{ __('wirechat::chat.actions.delete_for_everyone.confirmation_message') }}">
        <x-wirechat::glyph name="trash" />
        @lang('wirechat::chat.actions.delete_for_everyone.label')
    </x-wirechat::dropdown-item>
@endif


{{-- Dont show delete for me if is group --}}
@if ($canDeleteMessageForMe && ! $usesDeleteDialog)
<x-wirechat::dropdown-item dusk="delete_message_for_me" data-wc-danger wire:click="deleteForMe(messageToken($event))" wire:confirm="{{ __('wirechat::chat.actions.delete_for_me.confirmation_message') }}">
    <x-wirechat::glyph name="trash" />
    @lang('wirechat::chat.actions.delete_for_me.label')
</x-wirechat::dropdown-item>
@endif


@if ($canPinMessage)
    <x-wirechat::dropdown-item dusk="pin_message_button" x-on:click="pinMessage($event)">
        <x-wirechat::glyph name="pin" />
        @lang('wirechat::chat.pins.pin')
    </x-wirechat::dropdown-item>
@endif

@if ($canUnpinMessage)
    <x-wirechat::dropdown-item dusk="unpin_message_button" wire:click="unpinMessage(messageToken($event))">
        <x-wirechat::glyph name="unpin" />
        @lang('wirechat::chat.pins.unpin')
    </x-wirechat::dropdown-item>
@endif

@if ($canAskForReply ?? false)
    <x-wirechat::dropdown-item dusk="ask_reply_button" wire:click="markNeedsReply(messageToken($event))">
        <x-wirechat::glyph name="chat" />
        @lang('wirechat::chats.reply_marks.mark')
    </x-wirechat::dropdown-item>
@endif

@if ($canRemoveReplyMark ?? false)
    <x-wirechat::dropdown-item dusk="remove_reply_mark_button" wire:click="unmarkNeedsReply(messageToken($event))">
        <x-wirechat::glyph name="check" />
        @lang('wirechat::chats.reply_marks.unmark')
    </x-wirechat::dropdown-item>
@endif

@if ($canMarkImportant ?? false)
    @if ($isImportant)
        <x-wirechat::dropdown-item dusk="unmark_important_button" wire:click="unmarkImportant(messageToken($event))">
            <x-wirechat::glyph name="unstar" />
            @lang('wirechat::chat.important.unmark')
        </x-wirechat::dropdown-item>
    @else
        <x-wirechat::dropdown-item dusk="mark_important_button" wire:click="markImportant(messageToken($event))">
            <x-wirechat::glyph name="star" />
            @lang('wirechat::chat.important.mark')
        </x-wirechat::dropdown-item>
    @endif
@endif

@if ($canForwardMessage)
    <x-wirechat::dropdown-item dusk="forward_message_button" x-on:click="forwardMessage($event)">
        <x-wirechat::glyph name="forward" :mirror="true" />
        @lang('wirechat::chat.actions.forward.label')
    </x-wirechat::dropdown-item>
@endif

@if ($canSelectMessage ?? $canForwardMessage)
    <x-wirechat::dropdown-item dusk="select_message_button" x-on:click="selectMessage($event)">
        <x-wirechat::glyph name="select" />
        @lang('wirechat::chat.actions.forward.select')
    </x-wirechat::dropdown-item>
@endif

@if ($canQuoteMessage)
    <x-wirechat::dropdown-item dusk="quote_message_button" x-on:click="quoteMessage($event)">
        <x-wirechat::glyph name="quote" />
        @lang('wirechat::chat.actions.quote.label')
    </x-wirechat::dropdown-item>
@endif

@if ($canReplyToMessage)
<x-wirechat::dropdown-item dusk="reply_to_message_button" wire:click="setReply(messageToken($event))">
    <x-wirechat::glyph name="reply" :mirror="true" />
    @lang('wirechat::chat.actions.reply.label')
</x-wirechat::dropdown-item>
@endif

@if ($canShowReadInfo)
    @include('wirechat::livewire.chat.partials.read-info')
@endif
