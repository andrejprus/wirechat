<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\ImportantMessage;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;

/** The private marks of one participant. Every read and write is scoped to them. */
class ImportantMessages
{
    public function mark(Participant $participant, Message $message): void
    {
        ImportantMessage::query()->createOrFirst([
            'participant_id' => $participant->getKey(),
            'message_id' => $message->getKey(),
        ]);
    }

    public function unmark(Participant $participant, Message $message): void
    {
        ImportantMessage::query()->where('participant_id', $participant->getKey())
            ->where('message_id', $message->getKey())->delete();
    }

    /**
     * Which of these messages the participant has marked, in one query.
     *
     * @param  list<int>  $messages
     * @return array<int, true> keyed by message id
     */
    public function among(Participant $participant, array $messages): array
    {
        if ($messages === []) {
            return [];
        }

        return ImportantMessage::query()->where('participant_id', $participant->getKey())
            ->whereIn('message_id', $messages)->pluck('message_id')
            ->mapWithKeys(static fn ($id): array => [(int) $id => true])->all();
    }

    /**
     * The marked messages the participant can still see, newest first: deleted
     * and cleared ones drop out on their own.
     *
     * @return EloquentCollection<int, Message>
     */
    public function messages(Conversation $conversation, Participant $participant, int $limit): EloquentCollection
    {
        $messages = $conversation->messages();

        /** @var EloquentCollection<int, Message> */
        return $messages->whereIn(
            $messages->getRelated()->getQualifiedKeyName(),
            ImportantMessage::query()->where('participant_id', $participant->getKey())->select('message_id'),
        )->with(['attachment', 'participant.participantable'])
            ->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get();
    }
}
