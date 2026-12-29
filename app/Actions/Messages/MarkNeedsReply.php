<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Services\ReplyMarks;

/**
 * Marks one's own message as needing a reply, or takes the mark back. The caller
 * has checked that the viewer may view the chat and that no PIN closes it.
 */
class MarkNeedsReply
{
    /**
     * @param  string  $token  the message's key, encrypted as its row carries it
     * @param  Closure(): bool  $mayPost  whether the viewer may write into the chat now
     * @param  Closure(): void  $limit  counts the write against the account's minute
     */
    public function mark(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        string $token,
        Closure $mayPost,
        Closure $limit,
    ): void {
        $message = $this->message($panel, $viewer, $conversation, $token);
        $participant = $conversation->participant($viewer);
        $marks = app(ReplyMarks::class);

        abort_unless($mayPost() && $message->ownedBy($viewer) && ! isset($message->meta['service'])
            && $marks->answerable($viewer, $conversation, $participant), 403);

        $limit();
        $marks->mark($message);
    }

    /**
     * The author may take the mark back also after others can no longer write.
     *
     * @param  string  $token  the message's key, encrypted as its row carries it
     * @param  Closure(): void  $limit  counts the write against the account's minute
     */
    public function unmark(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, string $token, Closure $limit): void
    {
        $message = $this->message($panel, $viewer, $conversation, $token);

        abort_unless($message->ownedBy($viewer), 403);

        $limit();
        app(ReplyMarks::class)->unmark($message);
    }

    private function message(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, string $token): Message
    {
        abort_unless($panel->hasReplyMarks(), 403);

        return app(OpenChat::class)->message($panel, $viewer, $conversation, $token);
    }
}
