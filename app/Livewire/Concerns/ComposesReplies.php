<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Computed;
use Wirechat\Wirechat\Actions\Messages\ChooseReply;
use Wirechat\Wirechat\Ui\Presenters\ChatMessagesPresenter;

/**
 * The message the composer answers, and the quoted part of it.
 *
 * @property-read array<int, true> $deletedQuoteIds
 */
trait ComposesReplies
{
    /**
     * Originals of these replies that the viewer deleted for themselves: a
     * reply must not show them their text or file again. Not cached: loading
     * or deleting in the same request changes the answer.
     *
     * @return array<int, true> keyed by message id
     */
    #[Computed(cache: false)]
    protected function deletedQuoteIds(): array
    {
        return app(ChatMessagesPresenter::class)->deletedQuotes($this->auth, $this->flattenLoadedMessages());
    }

    public function setReply(string $id): void
    {
        $this->replyMessage = app(ChooseReply::class)->handle($this->panel(), $this->auth, $this->conversation, $this->authParticipant, $id);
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
        app(ChooseReply::class)->mustOfferQuotes($this->panel());
        $this->setReply($id);

        if ($found = app(ChooseReply::class)->quote($this->replyMessage, $quote, $offset)) {
            $this->replyQuote = $found;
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
        return app(ChooseReply::class)->active($this->replyQuote, $this->replyMessage);
    }

    private function quoteKey(): ?string
    {
        return app(ChooseReply::class)->key($this->activeQuote());
    }

    /** @return array<string, mixed> */
    private function quoteForSend(): array
    {
        return app(ChooseReply::class)->meta($this->panel(), $this->conversation, $this->activeQuote());
    }
}
