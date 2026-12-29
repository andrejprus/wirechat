<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;
use Wirechat\Wirechat\Actions\Chats\MarkDraft;
use Wirechat\Wirechat\Actions\Messages\Composition;
use Wirechat\Wirechat\Actions\Messages\SendLike;
use Wirechat\Wirechat\Actions\Messages\SendMessage;
use Wirechat\Wirechat\Enums\WriteState;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\SentDraft;
use Wirechat\Wirechat\Services\Posting;
use Wirechat\Wirechat\Support\Enums\ToastType;

/** Sending what is in the composer: text, attachments and the heart. */
trait SendsMessages
{
    /**
     * The browser's token for the send of the composer, kept with its draft. It
     * is stored with the message, so that a repeat stores nothing twice.
     */
    #[FlatInput]
    public $sendToken = null;

    /** The same for the heart, which is sent apart from the composer. */
    #[FlatInput]
    public $likeToken = null;

    /**
     * Stored sends whose files this request found gone from the composer.
     *
     * @var list<object>
     */
    protected array $deliveredSends = [];

    /**
     * Whether the send with this token stored this text, so that the browser does
     * not offer it again as a draft.
     */
    #[Renderless]
    public function wasDelivered(mixed $token, mixed $text): bool
    {
        return app(SentDraft::class)->delivered($this->authParticipant, $token, $text, fn (): bool => $this->canStillRead());
    }

    private function finishStoredSend(): bool
    {
        if (! $this->authParticipant || ! $this->canStillRead()) {
            return false;
        }

        if (! $this->leftWithSend() && ! app(SendMessage::class)->isStored($this->composition(), $this->conversation, $this->authParticipant)) {
            return false;
        }

        $this->showStoredSend();

        return true;
    }

    private function showStoredSend(): void
    {
        $this->reloadLoadedWindow();
        $this->finishSend();
    }

    /** Whether files that are gone left with a send that held all the composer still holds. */
    private function leftWithSend(): bool
    {
        foreach ($this->deliveredSends as $send) {
            if (app(SendMessage::class)->holds($send, $this->composition())) {
                return true;
            }
        }

        return false;
    }

    /** Before a render: a composer whose files were sent does not keep their caption. */
    protected function settleDeliveredSend(): void
    {
        if ($this->leftWithSend()) {
            $this->resetSentDraft();
        }

        $this->deliveredSends = [];
    }

    /** Whether the composer of this chat holds unsent text. */
    #[Renderless]
    public function markDraft(mixed $drafted): void
    {
        app(MarkDraft::class)->handle($this->panel(), $this->authParticipant, $drafted);
    }

    /**
     * Whether a text left behind while it was being sent did arrive, so that the
     * browser does not offer it again as a draft. Looks only at the viewer's own
     * messages in this chat since the send began.
     */
    #[Renderless]
    public function wasSent(mixed $text, mixed $seconds): bool
    {
        return app(SentDraft::class)->sent($this->conversation, $this->authParticipant, $text, $seconds, fn (): bool => $this->canStillRead());
    }

    /**
     * Whether sending the composer again cannot post it twice. Asked before a
     * send that got no answer is repeated. Every send is stored with a token, so
     * only one whose files already left with it has nothing left to repeat.
     */
    public function canSendAgain(mixed $text, mixed $seconds): bool
    {
        $allowed = app(SentDraft::class)->mayRepeat($this->authParticipant, $text, $seconds, fn (): bool => $this->canStillRead());

        // The one case that renders: the composer empties.
        if ($allowed && $this->deliveredSends !== [] && $this->finishStoredSend()) {
            return false;
        }

        $this->skipRender();

        return $allowed;
    }

    /**
     * Send a message  */
    public function sendMessage()
    {
        // Before anything could refuse it: what is stored already was accepted.
        if ($this->finishStoredSend()) {
            return;
        }

        $this->authorizeSend();

        if ($this->uploadFailed) {
            return;
        }

        $written = app(SendMessage::class)->handle(
            $this->panel(), $this->auth, $this->conversation, $this->authParticipant, $this->composition(),
            limit: fn () => $this->rateLimit(),
            validate: fn (?string $field, array $rules, array $messages) => $this->validateComposer($field, $rules, $messages),
            announce: fn (Message $message) => $this->dispatchMessageCreatedEvent($message),
            stored: fn (array $messages) => $this->pushMessages($messages),
        );

        switch ($written->state) {
            case WriteState::Repeated:
                $this->showStoredSend();
                break;
            case WriteState::Invalid:
                foreach ($written->invalid?->errors() ?? [] as $field => $messages) {
                    $this->addError($field, $messages[0]);
                }

                // Not the exception's message: that appends an English count of the other errors.
                return $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $written->warning);
            case WriteState::Full:
                $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $written->warning);
                break;
            case WriteState::Incomplete:
                $this->notifyIncompleteAction();
                break;
            default:
                $this->finishSend();
        }

        return null;
    }

    /**
     * Checks the composer by the rules of a send: the named field alone, or all of it.
     *
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     */
    private function validateComposer(?string $field, array $rules, array $messages): void
    {
        if ($field !== null) {
            $this->validateOnly($field, $rules, $messages);

            return;
        }

        // A passed validation empties the error bag: the edit keeps what it says.
        $editErrors = $this->getErrorBag()->get('editBody');
        $this->validate($rules, $messages);

        foreach ($editErrors as $error) {
            $this->addError('editBody', $error);
        }
    }

    private function authorizeSend(): void
    {
        $this->authParticipant = app(Posting::class)->authorizeSend(
            $this->panel(), $this->auth, $this->conversation, $this->authParticipant, $this->receiver, $this->replyMessage,
            fn (): bool => $this->canSendMessage(),
            fn (Participant $participant): bool => $this->canPostMessages($participant),
        );
    }

    private function finishSend(): void
    {
        $this->resetSentDraft();
        $this->unreadBelow = 0;
        $this->refreshConversationList(rowsOnly: true);
        $this->dispatch('scroll-bottom');
    }

    /** @param array<mixed> $keep Selections made after restoring an in-flight send. */
    private function resetSentDraft(array $keep = []): void
    {
        $this->sendAttempt = (string) Str::uuid();
        $this->sendToken = null;
        $this->reset('body', 'mentionIds');
        $this->resetErrorBag('body');
        foreach (['media', 'files'] as $field) {
            $this->{$field} = array_values(array_filter(
                $this->{$field},
                static fn ($index) => ($keep[$field][$index] ?? null) === true,
                ARRAY_FILTER_USE_KEY
            ));
            if ($this->{$field} === []) {
                $this->resetErrorBag([$field, $field.'.*']);
            }
        }
        $this->prunePhotoTags();
        if (($keep['reply'] ?? null) !== true) {
            $this->removeReply();
        }
    }

    private function composition(): Composition
    {
        return new Composition(
            body: $this->body,
            media: $this->media,
            files: $this->files,
            reply: $this->replyMessage,
            quote: $this->activeQuote(),
            mentionIds: $this->mentionIds,
            photoTags: $this->photoTags,
            token: $this->sendToken,
            attempt: $this->sendAttempt ?? $this->getId(),
        );
    }

    /** Send Like as  message */
    public function sendLike()
    {
        $like = app(SendLike::class);
        $like->mustBeOffered($this->panel(), $this->authParticipant);

        $token = $this->likeToken;
        $this->likeToken = null;

        if ($like->isStored($this->authParticipant, $token, fn (): bool => $this->canStillRead())) {
            $this->showStoredLike();

            return;
        }

        $this->authParticipant = $like->authorize(
            $this->auth, $this->conversation, $this->receiver,
            fn (): bool => $this->canSendMessage(),
            fn (Participant $participant): bool => $this->canPostMessages($participant),
        );

        $written = $like->handle(
            $this->panel(), $this->auth, $this->conversation, $this->authParticipant, $token,
            limit: fn () => $this->rateLimit(),
            announce: fn (Message $message) => $this->dispatchMessageCreatedEvent($message),
            stored: function (Message $message): void {
                $this->pushMessages([$message]);
                $this->refreshConversationList(rowsOnly: true);
                $this->dispatch('scroll-bottom');
            },
        );

        switch ($written->state) {
            case WriteState::Repeated:
                $this->showStoredLike();
                break;
            case WriteState::Full:
                $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $written->warning);
                break;
            case WriteState::Incomplete:
                $this->notifyIncompleteAction();
                break;
        }
    }

    private function showStoredLike(): void
    {
        $this->reloadLoadedWindow();
        $this->refreshConversationList(rowsOnly: true);
        $this->dispatch('scroll-bottom');
    }
}
