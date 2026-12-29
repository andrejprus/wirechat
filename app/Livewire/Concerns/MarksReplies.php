<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Computed;
use Wirechat\Wirechat\Actions\Messages\MarkNeedsReply;
use Wirechat\Wirechat\Ui\Presenters\ChatMessagesPresenter;

/**
 * Marking one's own messages as needing a reply, in the chat component.
 *
 * @property-read array<int, true> $replyMarkedIds
 */
trait MarksReplies
{
    use SendsToasts;

    /**
     * The marked messages of the loaded page, read once for the list and its signature.
     *
     * @return array<int, true>
     */
    #[Computed]
    protected function replyMarkedIds(): array
    {
        return app(ChatMessagesPresenter::class)->replyMarks($this->panel(), $this->flattenLoadedMessages());
    }

    public function markNeedsReply(string $id): void
    {
        app(MarkNeedsReply::class)->mark(
            $this->panel(), $this->auth, $this->conversation, $id, fn (): bool => $this->postingAllowed, fn () => $this->rateLimit(),
        );

        unset($this->replyMarkedIds);
        $this->notifyDone(__('wirechat::toasts.marked_reply'));
    }

    /** The author may take the mark back also after others can no longer write. */
    public function unmarkNeedsReply(string $id): void
    {
        app(MarkNeedsReply::class)->unmark($this->panel(), $this->auth, $this->conversation, $id, fn () => $this->rateLimit());

        unset($this->replyMarkedIds);
    }

    /** Somebody else marked a message, took the mark back or answered it. */
    public function refreshReplyMarks(): void
    {
        $this->refreshConversationList();
    }
}
