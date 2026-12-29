<?php

namespace Wirechat\Wirechat\Services;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;

/** Who may write into a chat. */
class Posting
{
    /** Whether the other person of a private chat takes messages from the viewer. */
    public function peerAccepts(Model|Authenticatable|null $viewer, ?Conversation $conversation, mixed $receiver): bool
    {
        if (! $conversation?->isPrivate() || ! $receiver instanceof Model) {
            return true;
        }

        return $viewer !== null && method_exists($viewer, 'canSendMessageTo') && $viewer->canSendMessageTo($receiver);
    }

    /**
     * Whether the viewer may currently write into the chat as this participant,
     * which has to be their own: a browser may have named it.
     *
     * @param  mixed  $receiver  the other person of a private chat
     * @param  Closure(): bool  $peerAccepts  asked for a private chat only
     */
    public function allows(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        ?Participant $participant,
        mixed $receiver,
        Closure $peerAccepts,
    ): bool {
        if (! $participant instanceof Participant || ! $viewer instanceof Model
            || (string) $participant->conversation_id !== (string) $conversation->getKey()
            || (string) $participant->participantable_id !== (string) $viewer->getKey()
            || $participant->participantable_type !== $viewer->getMorphClass()) {
            return false;
        }

        // A secret chat is written on its own page, which checks its keys and envelope.
        if (app(SecretChats::class)->isSecret($conversation->getKey())) {
            return false;
        }

        if ($conversation->isPrivate()) {
            return $peerAccepts()
                && Access::conversation($viewer, 'sendMessage', $conversation, $participant, $receiver instanceof Model ? $receiver : null);
        }

        if ($conversation->isSelf() && ! $panel->hasSelfMessaging()) {
            return false;
        }

        return Access::post($viewer, $conversation, $participant);
    }
}
