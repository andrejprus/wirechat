<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Actions\Messages\EditMessage;
use Wirechat\Wirechat\Enums\WriteState;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Enums\ToastType;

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
        app(EditMessage::class)->mustBeOffered($this->panel(), $this->auth);

        $message = $this->editingMessageId === null && $this->authParticipant && $this->canStillRead() && $this->postingAllowed
            ? app(EditMessage::class)->latest($this->conversation, $this->authParticipant)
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

        $written = app(EditMessage::class)->handle(
            $this->panel(), $this->auth, $this->conversation, $this->receiver,
            encrypt($this->editingMessageId), $this->editBody, $this->editMentionIds,
            mayPost: fn (Participant $participant): bool => $this->canPostMessages($participant),
            validate: fn (array $rules): array => $this->validateOnly('editBody', $rules),
            limit: fn () => $this->rateLimit(),
            saved: function (Message $message): void {
                $this->cancelEditingMessage();
                $this->syncLoadedMessage($message);
                $this->refreshConversationList(rowsOnly: true);
            },
        );

        match ($written->state) {
            WriteState::Unchanged => $this->cancelEditingMessage(),
            WriteState::Full => $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $written->warning),
            WriteState::Incomplete => $this->notifyIncompleteAction(),
            default => $this->notifyDone(__('wirechat::toasts.message_updated')),
        };
    }

    private function resolveEditableMessage(string $id): Message
    {
        return app(EditMessage::class)->message(
            $this->panel(), $this->auth, $this->conversation, $this->receiver, $id,
            fn (Participant $participant): bool => $this->canPostMessages($participant),
        );
    }
}
