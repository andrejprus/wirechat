<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Events\ReplyMarksUpdated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\ReplyMark;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\MessageDelivery;

/** Messages that wait for a reply. */
class ReplyMarks
{
    /**
     * Whether any panel uses the marks. Messages are written outside panel
     * requests too, and a host without the feature needs no table.
     */
    public function enabled(): bool
    {
        return array_any(app(PanelRegistry::class)->all(), static fn ($panel): bool => $panel->hasReplyMarks());
    }

    /**
     * Whether others can answer this participant here: nobody else reads saved
     * messages, and in an announcement group or a blocked chat they cannot write.
     */
    public function answerable(Model|Authenticatable|null $user, Conversation $conversation, ?Participant $participant): bool
    {
        if ($participant === null || $conversation->isSelf()) {
            return false;
        }

        if ($conversation->isGroup()) {
            return (bool) $conversation->group?->allowsMembersToSendMessages();
        }

        // In a private chat the same holds as for pinning for both: each can write to the other.
        return app(Pins::class)->mayPinForAll($user, $conversation, $participant);
    }

    /**
     * Which of these messages carry the mark, in one query.
     *
     * @param  list<int>  $messages
     * @return array<int, true> keyed by message id
     */
    public function among(array $messages): array
    {
        if ($messages === []) {
            return [];
        }

        return ReplyMark::query()->whereIn('message_id', $messages)->pluck('message_id')
            ->mapWithKeys(static fn ($id): array => [(int) $id => true])->all();
    }

    public function mark(Message $message): bool
    {
        $mark = ReplyMark::query()->createOrFirst(['message_id' => $message->getKey()], [
            'conversation_id' => $message->conversation_id,
            'participant_id' => $message->participant_id,
        ]);

        if (! $mark->wasRecentlyCreated) {
            return false;
        }

        $this->announce($mark);

        return true;
    }

    public function unmark(Message $message): bool
    {
        return $this->remove(ReplyMark::query()->where('message_id', $message->getKey()));
    }

    /**
     * Clear what this new message answers: in a private chat everything the
     * other person asked before it, in a group only the message it quotes.
     */
    public function resolve(Message $message): void
    {
        if (isset($message->meta['service'])) {
            return;
        }

        $waiting = ReplyMark::query()->where('conversation_id', $message->conversation_id)
            ->where('participant_id', '!=', $message->participant_id);

        // Most chats have no mark: nothing else is read then.
        if (! (clone $waiting)->exists()) {
            return;
        }

        $type = Wirechat::conversationModelClass()::query()->withoutGlobalScopes()
            ->whereKey($message->conversation_id)->value('type');

        if ($type !== ConversationType::PRIVATE) {
            if ($message->reply_id === null) {
                return;
            }

            $waiting->where('message_id', $message->reply_id);
        }

        $this->remove($waiting);
    }

    /**
     * A mark of this chat list row that the viewer has to answer, read along
     * with the list. Messages the viewer deleted or cleared do not count.
     *
     * @return Builder<ReplyMark>
     */
    public function owedBy(Model|Authenticatable $viewer): Builder
    {
        $messages = Wirechat::messageModelClass()::query();
        // Asked per mark: a list of the ids would read every message there is.
        $messages->select($messages->getModel()->getQualifiedKeyName())
            ->whereColumn($messages->getModel()->getQualifiedKeyName(), (new ReplyMark)->qualifyColumn('message_id'));

        return ReplyMark::query()->select('id')
            ->whereColumn('conversation_id', (new (Wirechat::conversationModelClass()))->getQualifiedKeyName())
            ->whereNotIn('participant_id', Wirechat::participantModelClass()::query()->withoutGlobalScopes()
                ->whereParticipantable($viewer)->select('id'))
            ->whereExists($messages)
            ->limit(1);
    }

    /** @param Builder<ReplyMark> $query */
    private function remove(Builder $query): bool
    {
        $marks = $query->get();

        if ($marks->isEmpty() || ReplyMark::query()->whereKey($marks->modelKeys())->delete() === 0) {
            return false;
        }

        $this->announce($marks->first());

        return true;
    }

    private function announce(ReplyMark $mark): void
    {
        // The members' chat lists show who owes a reply, also with the chat closed.
        app(LiveUpdates::class)->chatRow($mark, $mark->conversation_id);

        $panel = app(PanelRegistry::class)->getCurrent();

        if (! $panel?->hasBroadcasting()) {
            return;
        }

        MessageDelivery::afterCommit($mark, static function () use ($mark, $panel): void {
            try {
                broadcast(new ReplyMarksUpdated($mark->conversation_id, $panel->getId()))->toOthers();
            } catch (\Throwable $failure) {
                MessageDelivery::reportFailure(ReplyMarksUpdated::class, $failure);
            }
        });
    }
}
