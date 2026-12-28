<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Events\MessageUpdated;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\Mentions;

/** Changing a sent message in the composer. The draft in `body` stays apart from the text in `editBody`. */
trait EditsMessages
{
    public function startEditingMessage(string $id): void
    {
        $message = $this->resolveEditableMessage($id);

        $this->resetErrorBag('editBody');
        $this->editingMessageId = (int) $message->getKey();
        $this->editBody = (string) $message->body;
        $this->editMentionIds = [];
        $this->focusMessageEditor = true;
    }

    public function cancelEditingMessage(): void
    {
        $this->resetErrorBag('editBody');
        unset($this->errorsBeforeUpload['editBody']);
        $this->editingMessageId = null;
        $this->editBody = '';
        $this->editMentionIds = [];
    }

    /**
     * Save the message opened with startEditingMessage().
     */
    public function updateMessage(): void
    {
        abort_unless($this->editingMessageId !== null, 404);

        $message = $this->resolveEditableMessage(encrypt($this->editingMessageId));

        $this->validateOnly('editBody', ['editBody' => 'required|string|max:'.$this->panel()->getMaxMessageLength()]);

        $mentions = Mentions::resolve($this->conversation, $this->editMentionIds, $this->editBody);
        $current = $message->meta['mentions'] ?? [];

        if ($this->editBody === (string) $message->body && Mentions::merge($current, $mentions) === Mentions::merge($current, [])) {
            $this->cancelEditingMessage();

            return;
        }

        $this->rateLimit();

        // While a request is pending, new text counts like a new message.
        $request = $this->conversation->pendingRequestLimiting($this->auth, $this->panel());

        if ($request && ! $this->reservePendingSlots($request, 1)) {
            return;
        }

        $saved = false;
        try {
            $saved = $message->editBody($this->editBody, $mentions);
        } finally {
            if (! $saved) {
                $request?->releasePendingMessages(1);
            }
        }

        if (! $saved) {
            $this->notifyIncompleteAction();

            return;
        }

        $this->cancelEditingMessage();
        $this->syncLoadedMessage($message);
        $this->refreshConversationList();
        $this->broadcastMessageChange(new MessageUpdated($message, $this->panel()->getId()));
    }

    private function resolveEditableMessage(string $id): Message
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasEditMessageAction(), 403);

        $message = $this->resolveActionableMessage($id);
        $this->resolvePostingParticipant();

        abort_unless($message->ownedBy($this->auth), 403);
        abort_if($message->isAttachment() || blank($message->body), 403);

        return $message;
    }
}
