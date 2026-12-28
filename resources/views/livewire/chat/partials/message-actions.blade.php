{{ $this->repeatedMenuEntries('message-menu-reactions', [
    'canReactToMessage' => $canReactToMessage,
    'canSeeReactors' => $canSeeReactors,
    'hasMoreReactions' => $hasMoreReactions,
    'reactionOptions' => $canReactToMessage ? $reactionOptions : [],
]) }}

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

{{ $this->repeatedMenuEntries('message-menu-entries', [
    'canDownloadAttachment' => $canDownloadAttachment,
    'canEditMessage' => $canEditMessage,
    'usesDeleteDialog' => $usesDeleteDialog,
    'canDeleteMessageForEveryone' => $canDeleteMessageForEveryone,
    'canDeleteMessageForMe' => $canDeleteMessageForMe,
    'canPinMessage' => $canPinMessage,
    'canUnpinMessage' => $canUnpinMessage,
    'canAskForReply' => $canAskForReply ?? false,
    'canRemoveReplyMark' => $canRemoveReplyMark ?? false,
    'canMarkImportant' => $canMarkImportant ?? false,
    'isImportant' => $isImportant ?? false,
    'canForwardMessage' => $canForwardMessage,
    'canSelectMessage' => $canSelectMessage ?? $canForwardMessage,
    'canQuoteMessage' => $canQuoteMessage,
    'canReplyToMessage' => $canReplyToMessage,
]) }}

@if ($canShowReadInfo)
    @include('wirechat::livewire.chat.partials.read-info')
@endif

@include('wirechat::livewire.chat.partials.message-actions-extra')
