<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Events\MessageUpdated;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\Mentions;

/** Changing a sent message in the composer. The draft in `body` stays apart from the text in `editBody`. */
trait EditsMessages
{
    use SendsToasts;

    /** The start of the text being changed, shown above the composer. */
    #[Locked]
    public ?string $editingPreview = null;

    public function startEditingMessage(string $id): void
    {
        $this->beginEditing($this->resolveEditableMessage($id));
    }

    /**
     * Edit the viewer's newest message that can be edited, for ArrowUp in an
     * empty composer. Does nothing when there is none.
     */
    public function editLastMessage(): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasEditMessageAction(), 403);

        $message = $this->editingMessageId === null && $this->authParticipant && $this->canStillRead() && $this->postingAllowed
            ? $this->conversation->messages()
                ->where('participant_id', $this->authParticipant->getKey())
                ->where('type', MessageType::TEXT)
                ->latest('created_at')->latest('id')->limit(20)->get()
                // Bodies may be encrypted, so they are checked after reading.
                ->first(fn (Message $message): bool => ! $message->isTampered() && filled($message->body) && ! isset($message->meta['service']))
            : null;

        if (! $message instanceof Message) {
            $this->skipRender();

            return;
        }

        $this->beginEditing($this->resolveEditableMessage(encrypt($message->getKey())));
    }

    private function beginEditing(Message $message): void
    {
        $this->resetErrorBag('editBody');
        $this->editingMessageId = (int) $message->getKey();
        $this->editBody = (string) $message->body;
        $this->editingPreview = Str::limit($this->editBody, 200);
        $this->editMentionIds = [];
        $this->focusMessageEditor = true;
    }

    public function cancelEditingMessage(): void
    {
        $this->resetErrorBag('editBody');
        unset($this->errorsBeforeUpload['editBody']);
        $this->editingMessageId = null;
        $this->editBody = '';
        $this->editingPreview = null;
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
        $this->refreshConversationList(rowsOnly: true);
        $this->broadcastMessageChange(new MessageUpdated($message, $this->panel()->getId()));
        $this->notifyDone(__('wirechat::toasts.message_updated'));
    }

    private function resolveEditableMessage(string $id): Message
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasEditMessageAction(), 403);

        $message = $this->resolveActionableMessage($id);
        $this->resolvePostingParticipant();

        abort_unless($message->ownedBy($this->auth), 403);
        abort_if($message->isAttachment() || $message->isTampered() || blank($message->body), 403);

        return $message;
    }
}
