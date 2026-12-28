<?php

namespace Wirechat\Wirechat\Services;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;

/**
 * Who counts as a confirmed friend: there is no list of friends, so it is the
 * other person of an accepted private chat. The request was accepted, or with
 * no request both have written. A request that waits or was turned down is
 * none. Secret chats do not count. Blocks are the caller's to apply.
 */
class Friends
{
    /**
     * @param  Closure(Builder<Conversation>): mixed|null  $scope  narrows the chats looked at
     * @return Collection<string, array{id: mixed, conversation: Conversation, first: mixed}> Keyed by "morph class|key".
     */
    public function of(Model $person, ?Closure $scope = null): Collection
    {
        $secret = Wirechat::formatTableName('secret_chats');
        $query = Wirechat::conversationModelClass()::query()
            ->where('type', ConversationType::PRIVATE)
            ->whereHasParticipant($person->getKey(), $person->getMorphClass())
            ->when(Schema::hasTable($secret), static fn ($query) => $query
                ->whereNotIn((new (Wirechat::conversationModelClass()))->getQualifiedKeyName(), DB::table($secret)->select('conversation_id')));
        if ($scope) {
            $scope($query);
        }
        $conversations = $query->get()->keyBy->getKey();
        if ($conversations->isEmpty()) {
            return collect();
        }

        $ids = $conversations->keys()->all();
        $requests = Wirechat::messageRequestModelClass()::query()->whereIn('conversation_id', $ids)->get(['conversation_id', 'status'])->groupBy('conversation_id');
        // The table itself: a cleared or deleted message still says when people met, and no text is read.
        $messages = DB::table(Wirechat::messageModelTable())->whereIn('conversation_id', $ids)
            ->selectRaw('conversation_id, count(distinct participant_id) as writers, min(created_at) as first')
            ->groupBy('conversation_id')->get()->keyBy('conversation_id');
        $peers = Wirechat::participantModelClass()::query()->withoutGlobalScopes()->whereIn('conversation_id', $ids)
            ->get(['conversation_id', 'participantable_id', 'participantable_type']);

        $friends = [];
        foreach ($peers as $peer) {
            if ($peer->participantable_type === $person->getMorphClass() && (string) $peer->participantable_id === (string) $person->getKey()) {
                continue;
            }

            $statuses = $requests->get($peer->conversation_id)?->pluck('status') ?? collect();
            $written = $messages->get($peer->conversation_id);

            if ($statuses->contains(MessageRequestStatus::PENDING) || $statuses->contains(MessageRequestStatus::DISMISSED)
                || (! $statuses->contains(MessageRequestStatus::ACCEPTED) && (int) ($written->writers ?? 0) < 2)) {
                continue;
            }

            $friends[$peer->participantable_type.'|'.$peer->participantable_id] = [
                'id' => $peer->participantable_id,
                'conversation' => $conversations[$peer->conversation_id],
                'first' => $written->first ?? null,
            ];
        }

        return collect($friends);
    }
}
