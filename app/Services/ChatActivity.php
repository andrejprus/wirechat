<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\ChatAction;
use Wirechat\Wirechat\Events\TypingChanged;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Access;

/**
 * Tells the other members what somebody is doing in a chat right now. Nothing is
 * stored and nothing is logged.
 */
class ChatActivity
{
    /** Pusher and Reverb take this many channels in one publish. */
    private const CHANNELS_PER_EVENT = 100;

    public function __construct(private readonly Presence $presence) {}

    /**
     * False when the user may not write to the conversation: then nothing is sent.
     */
    public function signal(Model|Authenticatable $user, Conversation $conversation, ChatAction $action): bool
    {
        $participant = $conversation->participant($user);

        if (! $participant instanceof Participant || $conversation->isSelfConversation() || ! Access::viewChat($user, $conversation)) {
            return false;
        }

        $others = Wirechat::participantModelClass()::query()
            ->where('conversation_id', $conversation->getKey())
            ->whereKeyNot($participant->getKey());

        if ($conversation->isPrivate()) {
            // A private peer who deleted the chat is still its peer.
            $others = Wirechat::participantModelClass()::withoutGlobalScopes()
                ->where('conversation_id', $conversation->getKey())
                ->whereKeyNot($participant->getKey());
        }

        $people = $others->with('participantable')->get()->pluck('participantable')->filter()->values();
        $receiver = $conversation->isPrivate() ? $people->first() : null;

        if (! $this->mayWrite($user, $conversation, $participant, $receiver)) {
            return false;
        }

        $panel = Wirechat::currentPanel();
        if (! $panel?->hasPresence() || ! $panel->hasBroadcasting()) {
            return true;
        }

        // The member shows nobody what they are doing. Allowed, but not sent.
        if (! Wirechat::settings($user)->typing_indicator_enabled) {
            return true;
        }

        // Unlike an account-wide presence refresh, a typing hint names a writer and a chat.
        $channels = $people
            ->reject(fn (Model $person): bool => $this->presence->blocks($person, $user))
            ->map(fn (Model $person): string => $this->presence->channel($panel, $person))
            ->values()->all();

        foreach (array_chunk($channels, self::CHANNELS_PER_EVENT) as $chunk) {
            broadcast(new TypingChanged(
                $chunk,
                $conversation->getKey(),
                hash('xxh128', $user->getMorphClass().'|'.$user->getKey()),
                (string) ($user->wirechat_name ?? ''),
                $action,
                (int) now()->getTimestampMs(),
            ));
        }

        return true;
    }

    private function mayWrite(Model|Authenticatable $user, Conversation $conversation, Participant $participant, ?Model $receiver): bool
    {
        if ($conversation->isGroup()) {
            if (! $conversation->group?->allowsMembersToSendMessages() && ! $participant->isAdmin()) {
                return false;
            }
        } elseif ($receiver !== null && method_exists($user, 'canSendMessageTo') && ! $user->canSendMessageTo($receiver)) {
            return false;
        }

        return Access::conversation($user, 'sendMessage', $conversation, $participant, $receiver);
    }
}
