<?php

namespace Wirechat\Wirechat\Policies;

use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;

/**
 * Permission rules for messages.
 *
 * Wirechat only consults these methods for members of the message's conversation.
 *
 * `$user` is left untyped so any participant model and guard can be used.
 * `$conversation` is the conversation the action is performed from, and
 * `$actorParticipant` the user's participant record in it, when known.
 */
class MessagePolicy
{
    public function reply($user, Message $message, ?Conversation $conversation = null, ?Participant $actorParticipant = null): bool
    {
        return true;
    }

    public function deleteForMe($user, Message $message, ?Conversation $conversation = null, ?Participant $actorParticipant = null): bool
    {
        return true;
    }

    public function deleteForEveryone($user, Message $message, ?Conversation $conversation = null, ?Participant $actorParticipant = null): bool
    {
        if ($message->ownedBy($user)) {
            return true;
        }

        // Admin rights only count in the group the message was sent in.
        if ($conversation === null || (string) $conversation->getKey() !== (string) $message->conversation_id) {
            $conversation = $message->conversation;
        }

        if ($actorParticipant !== null && (string) $actorParticipant->conversation_id !== (string) $message->conversation_id) {
            $actorParticipant = null;
        }

        if ($conversation->isGroup()) {
            return (bool) ($actorParticipant ?? $conversation->participant($user))?->isAdmin();
        }

        return $conversation->allowsDeletingPeerMessages($user);
    }
}
