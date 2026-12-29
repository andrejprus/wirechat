<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Mute;

/**
 * Silences the notifications of an open chat for a while, or turns them on again.
 * Not in a chat with oneself, and not while a message request waits there.
 */
class MuteChat
{
    /**
     * @param  ?Participant  $participant  the viewer's own, as the screen holds it
     * @param  mixed  $duration  one of Mute::DURATIONS, as the browser sent it
     * @param  Closure(): ?Conversation  $readable  the chat, while the viewer may still read it
     */
    public function mute(Model|Authenticatable|null $viewer, ?Participant $participant, mixed $duration, Closure $readable): void
    {
        abort_unless(in_array($duration, Mute::DURATIONS, true), 422);

        $this->set($viewer, $participant, $duration, $readable);
    }

    /**
     * @param  ?Participant  $participant  the viewer's own, as the screen holds it
     * @param  Closure(): ?Conversation  $readable  the chat, while the viewer may still read it
     */
    public function unmute(Model|Authenticatable|null $viewer, ?Participant $participant, Closure $readable): void
    {
        $this->set($viewer, $participant, null, $readable);
    }

    /** @param  Closure(): ?Conversation  $readable */
    private function set(Model|Authenticatable|null $viewer, ?Participant $participant, ?string $duration, Closure $readable): void
    {
        abort_unless($viewer !== null && ($conversation = $readable()) !== null, 403);
        abort_unless($participant !== null && ! $conversation->isSelf()
            && ! ($conversation->isPrivate() && $conversation->hasActiveMessageRequest()), 403);

        Mute::set($participant, $duration);
    }
}
