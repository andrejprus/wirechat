<?php

namespace Wirechat\Wirechat\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\MarkedUnread;

/**
 * From an open chat to the next one with unread messages. The server picks it:
 * the browser names no conversation.
 */
class NextUnreadChat
{
    /** The first chat of the list, other than the open one, with something unread that may be viewed. */
    public function after(Panel $panel, Model $viewer, Conversation $open): ?Conversation
    {
        $table = Wirechat::conversationModelTable();
        $messages = Wirechat::messageModelTable();

        $query = Wirechat::conversationModelClass()::query();
        $query->whereHasParticipant($viewer->getKey(), $viewer->getMorphClass());
        $query->withoutClosedSelfChats()
            ->whereKeyNot($open->getKey())
            ->listable()
            ->where(fn (Builder $unread) => $unread
                ->whereIn($table.'.id', (new UnreadMessages($viewer))->forAggregate()->select($messages.'.conversation_id'))
                ->when($panel->hasUnreadIndicator(), fn (Builder $query) => $query
                    ->orWhereIn($table.'.id', MarkedUnread::of($viewer)->select('conversation_id'))))
            ->withoutDeleted()
            ->withoutBlanks();

        // The same conditions the host puts on the chat list.
        $query = $panel->applyConversationsQueryModifier($query, $viewer);

        $next = $query->orderByDesc($table.'.updated_at')->orderByDesc($table.'.created_at')->orderByDesc($table.'.id')
            ->limit(20)->get()
            ->first(fn (Model $chat): bool => $chat instanceof Conversation && Access::viewChat($viewer, $chat));

        return $next instanceof Conversation ? $next : null;
    }
}
