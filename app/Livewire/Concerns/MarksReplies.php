<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Services\ReplyMarks;

/** Marking one's own messages as needing a reply, in the chat component. */
trait MarksReplies
{
    public function markNeedsReply(string $id): void
    {
        abort_unless($this->panel()->hasReplyMarks(), 403);

        $message = $this->resolveActionableMessage($id);
        $participant = $this->conversation->participant($this->auth);
        $marks = app(ReplyMarks::class);

        abort_unless($this->postingAllowed && $message->ownedBy($this->auth) && ! isset($message->meta['service'])
            && $marks->answerable($this->auth, $this->conversation, $participant), 403);

        $this->rateLimit();
        $marks->mark($message);
    }

    /** The author may take the mark back also after others can no longer write. */
    public function unmarkNeedsReply(string $id): void
    {
        abort_unless($this->panel()->hasReplyMarks(), 403);

        $message = $this->resolveActionableMessage($id);

        abort_unless($message->ownedBy($this->auth), 403);

        $this->rateLimit();
        app(ReplyMarks::class)->unmark($message);
    }

    /** Somebody else marked a message, took the mark back or answered it. */
    public function refreshReplyMarks(): void
    {
        $this->refreshConversationList();
    }
}
