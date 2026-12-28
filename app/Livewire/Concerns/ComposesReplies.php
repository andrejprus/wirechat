<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\Access;

/** The message the composer answers, and the quoted part of it. */
trait ComposesReplies
{
    public function setReply(string $id): void
    {
        abort_unless($this->panel()->hasMessageReplyAction(), 403);

        $query = Wirechat::messageModelClass()::query();
        $message = $query->whereKey($this->decryptRecordKey($id, $query->getModel()))
            ->where('conversation_id', $this->conversation->id)
            ->firstOrFail();

        abort_unless($this->auth->belongsToConversation($this->conversation), 403);
        abort_if(isset($message->meta['service']), 403);
        abort_unless(Access::message($this->auth, 'reply', $message, $this->conversation, $this->authParticipant), 403);

        $this->replyMessage = $message;
        $this->replyQuote = null;
        $this->dispatch('focus-input-field');
        // Choosing a reply leaves the edit: the composer shows one of them.
        if ($this->editingMessageId !== null) {
            $this->dispatch('wc-reply-chosen');
        }
        $this->refreshComposerPreviews();
    }

    /**
     * Reply to a part of a message. The browser only says which part: the text
     * is taken only if the message has it, else this is a plain reply.
     */
    public function setQuotedReply(string $id, mixed $quote = null, mixed $offset = 0): void
    {
        abort_unless($this->panel()->hasMessageQuoteAction(), 403);
        $this->setReply($id);

        if (is_string($quote) && ($found = $this->replyMessage->findQuote($quote, is_int($offset) ? $offset : 0))) {
            $this->replyQuote = ['id' => (int) $this->replyMessage->getKey(), 'text' => $found['text'], 'offset' => $found['offset']];
            $this->refreshComposerPreviews();
        }
    }

    public function removeReply()
    {
        $this->replyMessage = null;
        $this->replyQuote = null;
        $this->refreshComposerPreviews();
    }

    /** @return array{id: int, text: string, offset: int}|null */
    private function activeQuote(): ?array
    {
        return $this->replyQuote !== null && $this->replyQuote['id'] === (int) $this->replyMessage?->getKey()
            ? $this->replyQuote
            : null;
    }

    /**
     * The `meta` entry for the reply being sent. A quote that left the original
     * since it was chosen is dropped, and the reply goes without it.
     *
     * @return array<string, mixed>
     */
    private function quoteForSend(): array
    {
        $quote = $this->activeQuote();
        if ($quote === null || ! $this->panel()->hasMessageQuoteAction()) {
            return [];
        }

        $query = Wirechat::messageModelClass()::query();
        $found = $query->whereKey($quote['id'])->where('conversation_id', $this->conversation->id)
            ->first()?->findQuote($quote['text'], $quote['offset']);

        return $found ? Wirechat::messageModelClass()::quoteMeta($found) : [];
    }
}
