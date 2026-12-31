<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Queries\NextUnreadChat;
use Wirechat\Wirechat\Support\Enums\ToastType;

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
        $next = $this->auth instanceof Model
            ? app(NextUnreadChat::class)->after($this->panel(), $this->auth, $this->conversation)
            : null;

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
}
