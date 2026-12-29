<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ImportantMessages;
use Wirechat\Wirechat\Services\OpenChat;

/**
 * Marks a message as important for the viewer alone, or takes the mark back.
 * Nothing is broadcast, notified or written into the history. The caller has
 * checked that the viewer may view the chat and that no PIN closes it.
 */
class MarkImportant
{
    /**
     * @param  string  $token  the message's key, encrypted as its row carries it
     * @param  bool  $important  the mark that is wanted
     * @param  Closure(): void  $limit  counts the write against the account's minute
     */
    public function handle(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        string $token,
        bool $important,
        Closure $limit,
    ): void {
        abort_unless($panel->hasImportantMessages(), 403);

        $message = app(OpenChat::class)->message($panel, $viewer, $conversation, $token);
        $participant = $conversation->participant($viewer);

        abort_unless($participant !== null && ! isset($message->meta['service']), 403);

        $limit();

        $marks = app(ImportantMessages::class);
        $important ? $marks->mark($participant, $message) : $marks->unmark($participant, $message);
    }
}
