<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Mute;

/**
 * Silences the notifications of a chat for a while, or turns them on again: from
 * the open chat, or from its row in the list. The open chat offers it in no chat
 * with oneself and in none where a message request waits; a row offers what
 * ChatRowMenu lists.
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
        $this->set($viewer, $participant, $this->duration($duration), $readable);
    }

    /**
     * @param  ?Participant  $participant  the viewer's own, as the screen holds it
     * @param  Closure(): ?Conversation  $readable  the chat, while the viewer may still read it
     */
    public function unmute(Model|Authenticatable|null $viewer, ?Participant $participant, Closure $readable): void
    {
        $this->set($viewer, $participant, null, $readable);
    }

    /**
     * From the row of a listed chat.
     *
     * @param  mixed  $duration  one of Mute::DURATIONS, as the browser sent it
     * @param  Closure(string): Conversation  $offered  the chat of the row, refused where its
     *                                                  menu does not offer the entry of that name (see ChatRowMenu::entry)
     */
    public function muteListed(Model|Authenticatable|null $viewer, mixed $duration, Closure $offered): Conversation
    {
        $duration = $this->duration($duration);

        return $this->setListed($viewer, $offered('mute'), $duration);
    }

    /** @param  Closure(string): Conversation  $offered */
    public function unmuteListed(Model|Authenticatable|null $viewer, Closure $offered): Conversation
    {
        return $this->setListed($viewer, $offered('unmute'), null);
    }

    private function duration(mixed $duration): string
    {
        abort_unless(in_array($duration, Mute::DURATIONS, true), 422);

        return $duration;
    }

    private function setListed(Model|Authenticatable|null $viewer, Conversation $chat, ?string $duration): Conversation
    {
        $participant = $chat->participant($viewer);
        abort_if($participant === null, 403);

        Mute::set($participant, $duration);

        return $chat;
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
