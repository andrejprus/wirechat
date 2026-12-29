<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Support\Collection;
use Wirechat\Wirechat\Actions\Messages\AnnounceMessage;
use Wirechat\Wirechat\Actions\Messages\DeleteMessages;
use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Services\MessageForwarder;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\MessageDelivery;

/** Deleting messages in the open chat, for the viewer or for everyone, and dropping them from its window. */
trait DeletesMessages
{
    use SendsToasts;

    /** @var list<int> Withdrawals already reported to this chat during the current request. */
    private array $reportedWithdrawals = [];

    private function resolveDeletionTarget(string $id): Message
    {
        abort_unless($this->panel()->hasDeleteMessageActions(), 403);
        abort_unless(auth()->check(), 401);

        $query = Wirechat::messageModelClass()::query();
        $message = $query->whereKey($this->decryptRecordKey($id, $query->getModel()))->firstOrFail();
        abort_unless((string) $message->conversation_id === (string) $this->conversation->getKey(), 403);
        abort_unless($message->conversation && $this->auth->belongsToConversation($message->conversation), 403);
        // "X pinned a message" and its like are not messages to act on.
        abort_if(isset($message->meta['service']), 403);

        return $message;
    }

    private function authorizeDeletion(Message $message, bool $forEveryone, ?Participant $participant): void
    {
        $ability = $forEveryone ? 'deleteForEveryone' : 'deleteForMe';

        abort_unless(Access::message($this->auth, $ability, $message, $this->conversation, $participant), 403);
    }

    /**
     * Deletes messages that were already authorized.
     *
     * @param  Collection<int, Message>  $messages
     */
    private function deleteAuthorized(Collection $messages, bool $forEveryone): void
    {
        $removed = app(DeleteMessages::class)->handle($this->conversation, $messages, $this->auth, $forEveryone);

        if ($removed->count() < $messages->count()) {
            $this->notifyIncompleteAction();
        }

        if ($removed->isEmpty()) {
            return;
        }

        $this->removeMessages($removed);
        $this->refreshConversationList(rowsOnly: true);

        if ($removed->count() === $messages->count()) {
            $this->notifyDone(__($removed->count() > 1 ? 'wirechat::toasts.messages_deleted' : 'wirechat::toasts.message_deleted'));
        }

        if (! $forEveryone) {
            return;
        }

        foreach ($removed as $message) {
            MessageDelivery::afterCommit($message, function () use ($message) {
                try {
                    MessageDeleted::dispatch($message, $this->panel);
                    app(AnnounceMessage::class)->toPendingRecipient($this->conversation, $message, $this->panel()->getId());
                } catch (\Throwable $failure) {
                    MessageDelivery::reportFailure(MessageDeleted::class, $failure);
                }
            });
        }
    }

    public function deleteForMe(string $id): void
    {
        $message = $this->resolveDeletionTarget($id);
        $this->authorizeDeletion($message, false, $this->authParticipant);

        $this->deleteAuthorized(collect([$message]), false);
    }

    public function deleteForEveryone(string $id): void
    {
        $message = $this->resolveDeletionTarget($id);
        $this->authorizeDeletion($message, true, $this->conversation->participant($this->auth));

        $this->deleteAuthorized(collect([$message]), true);
    }

    /** Deletes the messages picked in the history: every one of them may be deleted, or none is. */
    public function deleteMessages(mixed $tokens, mixed $forEveryone = false): void
    {
        abort_unless(is_array($tokens) && $tokens !== [] && count($tokens) <= MessageForwarder::LIMIT
            && array_all($tokens, fn (mixed $token): bool => is_string($token)), 422);

        $forEveryone = $forEveryone === true;
        // Tokens differ on every render, so only the decrypted messages tell duplicates.
        $messages = collect(array_values($tokens))
            ->map(fn (string $token): Message => $this->resolveDeletionTarget($token))
            ->unique(fn (Message $message): mixed => $message->getKey());

        // Groups have no "delete for me".
        abort_if(! $forEveryone && $this->conversation->isGroup(), 403);

        $participant = $forEveryone ? $this->conversation->participant($this->auth) : $this->authParticipant;
        $messages->each(fn (Message $message) => $this->authorizeDeletion($message, $forEveryone, $participant));

        $this->deleteAuthorized($messages, $forEveryone);
    }

    /** @param  array<int, int>  $ids */
    private function reportWithdrawals(array $ids): void
    {
        // Hydration and the subsequent broadcast action can discover the same removal.
        $new = array_values(array_diff($ids, $this->reportedWithdrawals));
        if ($new !== []) {
            array_push($this->reportedWithdrawals, ...$new);
            $this->dispatch('wc-messages-removed', ids: $new)->self();
        }
    }

    /** @param  Collection<int, Message>  $messages */
    private function removeMessages(Collection $messages): void
    {
        $ids = $messages->map(fn (Message $message): mixed => $message->getKey())->all();
        $this->reportWithdrawals($ids);
        $flat = $this->flattenLoadedMessages()->reject(fn (Message $row) => in_array($row->getKey(), $ids, true));
        $this->setLoadedMessagesFromFlat($flat);
        $this->syncCanLoadFlags();
        // Older messages may remain behind a window that was emptied.
        if ($flat->isEmpty()) {
            $this->loadMessages();
        }
        if (in_array($this->replyMessage?->getKey(), $ids, true)) {
            $this->removeReply();
        }
        if (in_array($this->editingMessageId, $ids, true)) {
            $this->cancelEditingMessage();
        }
    }
}
