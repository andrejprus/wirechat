<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;

/** A chat behind its PIN opens none of the dialogs that show or change it (see ChatLocks). */
trait RefusesLockedChat
{
    protected static function refuseLockedChat(Conversation $conversation): void
    {
        abort_if(app(ChatLocks::class)->isClosed($conversation->getKey(), auth()->user()), 403, __('wirechat::chat_lock.is_locked'));
    }

    /** Whoever may not open the chat is refused before its PIN is asked about. */
    private static function refuseUnreadableChat(Conversation $conversation, ?string $message = null): void
    {
        abort_unless(Access::conversation(auth()->user(), 'viewChat', $conversation), 403, $message ?? __('wirechat::errors.resource_forbidden'));
        self::refuseLockedChat($conversation);
    }

    /** The ability on the chat's group is asked before its PIN. */
    private static function requireGroupAbility(Conversation $conversation, string $ability, string $message, ?Participant $participant = null, ?Group $group = null): void
    {
        abort_unless(Access::group(auth()->user(), $ability, $group ?? $conversation->group, $participant), 403, $message);
        self::refuseLockedChat($conversation);
    }
}
