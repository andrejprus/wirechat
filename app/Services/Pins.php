<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\Pin;

/** The pinned messages of a chat, as one participant sees them. */
class Pins
{
    /** Pins shown at once, newest message first. */
    public const int LIMIT = 100;

    /**
     * Whether this participant may pin and unpin for everyone: admins in a
     * group, either side of a private chat, and the owner of saved messages.
     */
    public function mayPinForAll(Model|Authenticatable|null $user, Conversation $conversation, ?Participant $participant): bool
    {
        if ($participant === null || ! $user instanceof Model) {
            return false;
        }

        if ($conversation->isGroup()) {
            return $participant->isAdmin();
        }

        if ($conversation->isSelf()) {
            return true;
        }

        $peer = $conversation->peerParticipant($user)?->participantable;

        return $peer instanceof Model && ! $conversation->hasActiveMessageRequest()
            && method_exists($user, 'canSendMessageTo') && $user->canSendMessageTo($peer)
            && method_exists($peer, 'canSendMessageTo') && $peer->canSendMessageTo($user);
    }

    /**
     * Ids of the pinned messages: those of everyone, and the participant's own.
     *
     * @return array{all: list<int>, mine: list<int>}
     */
    public function ids(Conversation $conversation, ?Participant $participant): array
    {
        $pins = Pin::query()->where('conversation_id', $conversation->getKey())
            ->where(fn ($query) => $query->whereNull('participant_id')->orWhere('participant_id', $participant?->getKey()))
            ->get(['message_id', 'participant_id']);

        return [
            'all' => $pins->whereNull('participant_id')->pluck('message_id')->map(intval(...))->values()->all(),
            'mine' => $pins->whereNotNull('participant_id')->pluck('message_id')->map(intval(...))->values()->all(),
        ];
    }

    /**
     * The pinned messages the participant can still see: deleted and cleared
     * ones drop out on their own.
     *
     * @param  list<int>  $ids
     * @return EloquentCollection<int, Message>
     */
    public function messages(Conversation $conversation, array $ids): EloquentCollection
    {
        if ($ids === []) {
            return new EloquentCollection;
        }

        /** @var EloquentCollection<int, Message> */
        return $conversation->messages()->with(['attachment', 'participant.participantable'])
            ->whereKey($ids)->orderByDesc('created_at')->orderByDesc('id')->limit(self::LIMIT)->get();
    }

    /** @param int|null $participant null pins for everyone */
    public function pin(Conversation $conversation, Message $message, ?int $participant): bool
    {
        return Pin::query()->firstOrCreate([
            'conversation_id' => $conversation->getKey(),
            'message_id' => $message->getKey(),
            'participant_id' => $participant,
        ])->wasRecentlyCreated;
    }

    /**
     * @param  list<int>|null  $messages  null unpins every message
     * @param  bool  $forAll  Also remove the pins everyone sees.
     */
    public function unpin(Conversation $conversation, Participant $participant, ?array $messages, bool $forAll): int
    {
        return Pin::query()->where('conversation_id', $conversation->getKey())
            ->when($messages !== null, fn ($query) => $query->whereIn('message_id', $messages))
            ->where(fn ($query) => $query->where('participant_id', $participant->getKey())
                ->when($forAll, fn ($query) => $query->orWhereNull('participant_id')))
            ->delete();
    }
}
