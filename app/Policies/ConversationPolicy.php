<?php

namespace Wirechat\Wirechat\Policies;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;

/**
 * Permission rules for conversations.
 *
 * Membership and conversation type are checked by Wirechat before these methods
 * are consulted, so a policy (or a Gate::before callback) cannot open a
 * conversation to a non-member.
 *
 * `$user` is left untyped so any participant model and guard can be used.
 */
class ConversationPolicy
{
    /**
     * Start a private or self conversation, or send a message request.
     */
    public function createChats($user): bool
    {
        return (bool) $user->canCreateChats();
    }

    /**
     * Open a conversation and subscribe to its broadcast channel.
     * `$user->canAccessConversation()` must pass as well.
     */
    public function viewChat($user, Conversation $conversation): bool
    {
        return true;
    }

    /**
     * Pass messages of other chats on into this one.
     */
    public function forwardMessages($user, Conversation $conversation): bool
    {
        return true;
    }

    /**
     * Send a message or like from the chat screen.
     */
    public function sendMessage($user, Conversation $conversation, ?Model $receiver = null): bool
    {
        if (! $conversation->isPrivate()) {
            return true;
        }

        $receiver ??= $conversation->displayPeer($user);

        return ! $receiver || (bool) $user->canSendMessageTo($receiver);
    }
}
