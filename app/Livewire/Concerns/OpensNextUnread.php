<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Queries\UnreadMessages;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\MarkedUnread;

/**
 * From an open chat to the next one with unread messages. The server picks it:
 * the browser names no conversation.
 */
trait OpensNextUnread
{
    public function openNextUnread(): void
    {
        if (! $this->canStillRead()) {
            return;
        }

        $this->skipRender();
        $next = $this->nextUnreadConversation();

        if ($next === null) {
            $this->dispatch('wirechat-toast', type: ToastType::Info->value, message: __('wirechat::chat.next_unread.none'));

            return;
        }

        $url = $this->panel()->chatRouteIfRegistered($next->getKey());

        // A widget, or a panel without chat pages, opens it in place.
        if ($this->usesInternalWirechatNavigation() || $url === null) {
            $this->openChat($next->getKey());
        } else {
            $this->redirect($url, navigate: true);
        }
    }

    /** The first chat of the list, other than this one, with something unread that may be viewed. */
    private function nextUnreadConversation(): ?Model
    {
        $auth = $this->auth;
        if (! $auth instanceof Model) {
            return null;
        }

        $table = Wirechat::conversationModelTable();
        $messages = Wirechat::messageModelTable();

        $query = Wirechat::conversationModelClass()::query();
        $query->whereHasParticipant($auth->getKey(), $auth->getMorphClass());
        $query->withoutClosedSelfChats()
            ->whereKeyNot($this->conversation->getKey())
            ->listable()
            ->where(fn (Builder $unread) => $unread
                ->whereIn($table.'.id', (new UnreadMessages($auth))->forAggregate()->select($messages.'.conversation_id'))
                ->when($this->panel()->hasUnreadIndicator(), fn (Builder $query) => $query
                    ->orWhereIn($table.'.id', MarkedUnread::of($auth)->select('conversation_id'))))
            ->withoutDeleted()
            ->withoutBlanks();

        // The same conditions the host puts on the chat list.
        $query = $this->panel()->applyConversationsQueryModifier($query, $auth);

        return $query->orderByDesc($table.'.updated_at')->orderByDesc($table.'.created_at')->orderByDesc($table.'.id')
            ->limit(20)->get()
            ->first(fn (Model $chat): bool => $chat instanceof Conversation && Access::viewChat($auth, $chat));
    }
}
