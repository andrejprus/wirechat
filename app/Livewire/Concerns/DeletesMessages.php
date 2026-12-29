<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Support\Collection;
use Wirechat\Wirechat\Actions\Messages\DeleteMessages;
use Wirechat\Wirechat\Models\Message;

/** Deleting messages in the open chat, for the viewer or for everyone, and dropping them from its window. */
trait DeletesMessages
{
    use SendsToasts;

    /** @var list<int> Withdrawals already reported to this chat during the current request. */
    private array $reportedWithdrawals = [];

    public function deleteForMe(string $id): void
    {
        $message = app(DeleteMessages::class)->message($this->panel(), $this->auth, $this->conversation, $id, false, $this->authParticipant);

        $this->withdraw(collect([$message]), false);
    }

    public function deleteForEveryone(string $id): void
    {
        $message = app(DeleteMessages::class)->message($this->panel(), $this->auth, $this->conversation, $id, true, $this->authParticipant);

        $this->withdraw(collect([$message]), true);
    }

    /** Deletes the messages picked in the history: every one of them may be deleted, or none is. */
    public function deleteMessages(mixed $tokens, mixed $forEveryone = false): void
    {
        $forEveryone = $forEveryone === true;
        $messages = app(DeleteMessages::class)->chosen($this->panel(), $this->auth, $this->conversation, $tokens, $forEveryone, $this->authParticipant);

        $this->withdraw($messages, $forEveryone);
    }

    /**
     * Deletes messages that were already authorized.
     *
     * @param  Collection<int, Message>  $messages
     */
    private function withdraw(Collection $messages, bool $forEveryone): void
    {
        app(DeleteMessages::class)->withdraw($this->panel(), $this->conversation, $messages, $this->auth, $forEveryone,
            function (Collection $removed) use ($messages): void {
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
            });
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
