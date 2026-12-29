<?php

namespace Wirechat\Wirechat\Actions\Groups;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;

/**
 * Takes the viewer out of the group of an open chat. The owner stays. The caller
 * has checked that the viewer may view the chat and that no PIN closes it.
 */
class LeaveGroup
{
    public function handle(Model|Authenticatable|null $viewer, Conversation $conversation): void
    {
        abort_unless($viewer !== null, 401);
        abort_unless($conversation->isGroup(), 403, __('wirechat::chat.messages.cannot_exit_self_or_private_conversation'));
        abort_if($viewer->isOwnerOf($conversation), 403, __('wirechat::chat.messages.owner_cannot_exit_conversation'));

        $viewer->exitConversation($conversation);
    }
}
