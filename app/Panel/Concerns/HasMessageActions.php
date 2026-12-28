<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

trait HasMessageActions
{
    protected int|Closure $undoSendSeconds = 0;

    protected bool|Closure $deleteMessageActions = true;

    protected bool|Closure $deleteAnyMessageInPrivateChats = false;

    protected bool|Closure $messageReplyAction = true;

    protected bool|Closure $messageQuoteAction = false;

    protected bool|Closure $copyMessageAction = false;

    protected bool|Closure $messageForwarding = false;

    protected bool|Closure $messagePinning = false;

    protected bool|Closure $importantMessages = false;

    protected bool|Closure $downloadAttachmentAction = false;

    protected bool|Closure $editMessageAction = false;

    protected bool|Closure $messageReactions = false;

    protected bool|Closure $messageReadTimes = false;

    protected bool|Closure $messageSearch = false;

    /** @var array<int, string>|Closure */
    protected array|Closure $reactionEmojis = ['👍', '❤️', '😂', '😮', '😢', '🙏'];

    /** Give the sender time to cancel before the composer submits. Zero sends immediately. */
    public function undoSend(int|Closure $seconds = 5): static
    {
        $this->undoSendSeconds = $seconds;

        return $this;
    }

    public function getUndoSendSeconds(): int
    {
        return max(0, (int) $this->evaluate($this->undoSendSeconds));
    }

    /**
     * Offer "Copy" on messages that have text.
     */
    public function copyMessageAction(bool|Closure $condition = true): static
    {
        $this->copyMessageAction = $condition;

        return $this;
    }

    /**
     * Offer "Download" in the actions menu of attachment messages.
     */
    public function downloadAttachmentAction(bool|Closure $condition = true): static
    {
        $this->downloadAttachmentAction = $condition;

        return $this;
    }

    /**
     * Let users edit the text of their own messages.
     */
    public function editMessageAction(bool|Closure $condition = true): static
    {
        $this->editMessageAction = $condition;

        return $this;
    }

    /**
     * Let users react to messages with an emoji. Requires the message reactions migration.
     */
    public function messageReactions(bool|Closure $condition = true): static
    {
        $this->messageReactions = $condition;

        return $this;
    }

    /**
     * Show when one's own message was read, and who has seen it in a small
     * group. Both sides need read receipts turned on. Requires the reads migration.
     */
    public function messageReadTimes(bool|Closure $condition = true): static
    {
        $this->messageReadTimes = $condition;

        return $this;
    }

    public function hasMessageReadTimes(): bool
    {
        return (bool) $this->evaluate($this->messageReadTimes);
    }

    /**
     * Search messages in a chat and in all chats, and list what was shared in a chat.
     */
    public function messageSearch(bool|Closure $condition = true): static
    {
        $this->messageSearch = $condition;

        return $this;
    }

    public function hasMessageSearch(): bool
    {
        return (bool) $this->evaluate($this->messageSearch);
    }

    /**
     * The emojis users can react with.
     *
     * @param  array<int, string>|Closure  $emojis
     */
    public function reactionEmojis(array|Closure $emojis): static
    {
        $this->reactionEmojis = $emojis;

        return $this;
    }

    public function hasCopyMessageAction(): bool
    {
        return (bool) $this->evaluate($this->copyMessageAction);
    }

    public function hasDownloadAttachmentAction(): bool
    {
        return (bool) $this->evaluate($this->downloadAttachmentAction);
    }

    public function hasEditMessageAction(): bool
    {
        return (bool) $this->evaluate($this->editMessageAction);
    }

    public function hasMessageReactions(): bool
    {
        return (bool) $this->evaluate($this->messageReactions);
    }

    /** @return array<int, string> */
    public function getReactionEmojis(): array
    {
        return array_values((array) $this->evaluate($this->reactionEmojis));
    }

    public function deleteMessageActions(bool|Closure $condition = true): static
    {
        $this->deleteMessageActions = $condition;

        return $this;
    }

    /**
     * Let both people of a private chat delete any of its messages for both of
     * them, not only their own. Groups keep their rules. Needs deleteMessageActions().
     */
    public function deleteAnyMessageInPrivateChats(bool|Closure $condition = true): static
    {
        $this->deleteAnyMessageInPrivateChats = $condition;

        return $this;
    }

    public function messageReplyAction(bool|Closure $condition = true): static
    {
        $this->messageReplyAction = $condition;

        return $this;
    }

    /**
     * Let a reply quote a part of the message it answers. Needs messageReplyAction().
     */
    public function messageQuoteAction(bool|Closure $condition = true): static
    {
        $this->messageQuoteAction = $condition;

        return $this;
    }

    public function hasMessageQuoteAction(): bool
    {
        return $this->hasMessageReplyAction() && (bool) $this->evaluate($this->messageQuoteAction);
    }

    /**
     * Let people forward messages to other chats and to saved messages.
     */
    public function messageForwarding(bool|Closure $condition = true): static
    {
        $this->messageForwarding = $condition;

        return $this;
    }

    public function hasMessageForwarding(): bool
    {
        return (bool) $this->evaluate($this->messageForwarding);
    }

    /**
     * Let people pin messages: admins in groups, either side of a private chat.
     */
    public function messagePinning(bool|Closure $condition = true): static
    {
        $this->messagePinning = $condition;

        return $this;
    }

    public function hasMessagePinning(): bool
    {
        return (bool) $this->evaluate($this->messagePinning);
    }

    /**
     * Let people mark messages as important for themselves only and list them.
     * Requires the important messages migration.
     */
    public function importantMessages(bool|Closure $condition = true): static
    {
        $this->importantMessages = $condition;

        return $this;
    }

    public function hasImportantMessages(): bool
    {
        return (bool) $this->evaluate($this->importantMessages);
    }

    public function hasDeleteMessageActions(): bool
    {
        return (bool) $this->evaluate($this->deleteMessageActions);
    }

    public function hasDeleteAnyMessageInPrivateChats(): bool
    {
        return $this->hasDeleteMessageActions() && (bool) $this->evaluate($this->deleteAnyMessageInPrivateChats);
    }

    public function hasMessageReplyAction(): bool
    {
        return (bool) $this->evaluate($this->messageReplyAction);
    }
}
