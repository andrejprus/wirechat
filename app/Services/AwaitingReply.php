<?php

namespace Wirechat\Wirechat\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\ReplyMark;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;
use Wirechat\Wirechat\Support\Mute;

/**
 * The chats in which somebody waits for the member to answer. Every question is
 * asked for a member given by name, so it holds without a signed-in user too.
 *
 * A private chat waits when the other person wrote last, a group when somebody
 * mentioned or quoted the member and nothing of theirs followed. A message
 * marked as needing a reply waits in both until the mark goes.
 *
 * @phpstan-type Waiting array{since: CarbonInterface, muted_until: CarbonInterface|null, archived: bool}
 */
class AwaitingReply
{
    /**
     * Keyed by conversation id, however long each has waited.
     *
     * @param  int|string|null  $conversation  only this one
     * @return array<int|string, Waiting>
     */
    public function of(Model $owner, int|string|null $conversation = null): array
    {
        $members = Wirechat::participantModelClass()::query()->whereParticipantable($owner)
            ->when($conversation !== null, fn (Builder $query) => $query->where('conversation_id', $conversation));
        $table = $members->getModel()->getTable();
        $members = $members->select($table.'.*')->addSelect([
            'wc_last' => $this->newest($owner, $table)->toBase(),
            'wc_called' => $this->calls($this->newest($owner, $table), $owner, $table)->toBase(),
        ])->with('conversation.group')->get();

        if ($members->isEmpty()) {
            return [];
        }

        $marked = $this->marks($members);
        $ids = $members->flatMap(fn (Participant $member): array => [$member->getAttribute('wc_last'), $member->getAttribute('wc_called')])
            ->merge($marked->flatten())->filter()->unique()->values();
        $messages = $this->visible($owner)->whereKey($ids->all())->toBase()
            ->get(['id', 'participant_id', 'created_at'])->keyBy('id');

        $waiting = [];
        foreach ($members as $member) {
            $chat = $member->conversation;

            if ($chat->isSelf() || ! $this->canAnswer($chat, $member)) {
                continue;
            }

            $last = $messages->get($member->getAttribute('wc_last'));
            $owed = $chat->isPrivate()
                ? ($last !== null && (int) $last->participant_id !== (int) $member->getKey() ? $last : null)
                : $messages->get($member->getAttribute('wc_called'));

            $since = collect([$owed, ...($marked->get($member->conversation_id)?->map(fn (int $id) => $messages->get($id))->all() ?? [])])
                ->filter(fn (?object $message): bool => $message !== null && $message->created_at !== null
                    && (int) $message->id > (int) $member->getAttribute('reply_dismissed_id')
                    && $this->kept($member, Carbon::parse($message->created_at)))
                ->min('created_at');

            if ($since !== null) {
                $waiting[$member->conversation_id] = [
                    'since' => Carbon::parse($since),
                    'muted_until' => $member->muted_until,
                    'archived' => $member->archived_at !== null,
                ];
            }
        }

        return $this->withoutRequestsAndBlocked($owner, $members, $waiting);
    }

    /**
     * The chats that have waited for `delay` seconds by `at`, and when the next
     * one will have. Muted and archived chats stay where they are.
     *
     * @return array{ids: list<int|string>, next: int|null}
     */
    public function due(Model $owner, int $delay, CarbonInterface $at, int|string|null $conversation = null): array
    {
        $ids = [];
        $next = null;

        foreach ($this->of($owner, $conversation) as $id => $chat) {
            if ($chat['archived']) {
                continue;
            }

            $from = $chat['since']->getTimestamp() + $delay;

            if (Mute::active($chat['muted_until'])) {
                $from = max($from, $chat['muted_until']->getTimestamp());
            }

            if ($from <= $at->getTimestamp()) {
                $ids[] = $id;
            } else {
                $next = $next === null ? $from : min($next, $from);
            }
        }

        return ['ids' => $ids, 'next' => $next];
    }

    /**
     * The conversations holding a mark the member has not answered, dismissed or not.
     *
     * @return list<int|string>
     */
    public function marked(Model $owner): array
    {
        $members = Wirechat::participantModelClass()::query()->whereParticipantable($owner)->get()->keyBy('conversation_id');
        $marked = $this->marks($members->values());
        $messages = $this->visible($owner)->whereKey($marked->flatten()->all())->toBase()->get(['id', 'conversation_id', 'created_at']);

        return array_values($messages->filter(fn (object $message): bool => $this->kept($members->get($message->conversation_id), Carbon::parse($message->created_at)))
            ->pluck('conversation_id')->unique()->all());
    }

    /**
     * Everything up to the newest message of the chat needs no reply any more.
     */
    public function dismiss(Participant $member): void
    {
        $newest = Wirechat::messageModelClass()::query()->withoutGlobalScopes()
            ->where('conversation_id', $member->conversation_id)->max('id');

        $member->forceFill(['reply_dismissed_id' => $newest])->save();
    }

    /**
     * Messages somebody wrote that the member has not deleted for themselves.
     * Notices of the system are nobody's words and ask for nothing.
     */
    public function visible(Model $owner): Builder
    {
        $messages = Wirechat::messageModelClass()::query()->withoutGlobalScope(WithoutRemovedMessages::class)
            ->whereDoesntHave('actions', WithoutRemovedMessages::deletionsBy($owner));
        $meta = $messages->getQuery()->getGrammar()->wrap($messages->qualifyColumn('meta'));

        return $messages->whereRaw("case when json_valid($meta) then json_extract($meta, '$.service') end is null");
    }

    /**
     * The id of the newest message in the chat of the outer participant row,
     * after what they cleared or deleted.
     */
    public function newest(Model $owner, string $members): Builder
    {
        $query = $this->visible($owner);
        $query->select($query->qualifyColumn('id'))
            ->whereColumn($query->qualifyColumn('conversation_id'), $members.'.conversation_id')
            ->orderByDesc($query->qualifyColumn('created_at'))->orderByDesc($query->qualifyColumn('id'))->limit(1);

        foreach (['conversation_cleared_at', 'conversation_deleted_at'] as $cutoff) {
            $query->where(fn (Builder $later) => $later->whereNull($members.'.'.$cutoff)
                ->orWhereColumn($query->qualifyColumn('created_at'), '>', $members.'.'.$cutoff));
        }

        return $query;
    }

    /** Narrows to the newest mention or quote of the member that they have not written after. */
    private function calls(Builder $messages, Model $owner, string $members): Builder
    {
        $table = $messages->getModel()->getTable();
        $grammar = $messages->getQuery()->getGrammar();
        $meta = $grammar->wrap($table.'.meta');
        $created = $grammar->wrap($table.'.created_at');
        $member = $grammar->wrap($members.'.id');
        $all = $grammar->wrapTable($table);
        $mine = $grammar->wrap('wc_mine');

        return $messages->whereColumn($table.'.participant_id', '!=', $members.'.id')
            ->where(function (Builder $query) use ($owner, $meta, $table, $all, $member): void {
                $query->whereRaw("case when json_valid($meta) then exists (select 1 from json_each($meta, '$.mentions') as wc_mention
                        where case when wc_mention.type = 'object' then json_extract(wc_mention.value, '$.type') = ?
                            and cast(json_extract(wc_mention.value, '$.id') as text) = ? end) else 0 end",
                    [$owner->getMorphClass(), (string) $owner->getKey()])
                    ->orWhereRaw($query->getQuery()->getGrammar()->wrap($table.'.reply_id')." in (select id from $all as wc_quoted where wc_quoted.participant_id = $member)");
            })
            ->whereRaw("$created > coalesce((select max($mine.created_at) from $all as $mine where $mine.participant_id = $member
                and $mine.deleted_at is null and case when json_valid($mine.meta) then json_extract($mine.meta, '$.service') end is null), '')");
    }

    /**
     * The marked messages of others, in one query.
     *
     * @param  Collection<int, Participant>  $members
     * @return Collection<int|string, Collection<int, int>> message ids keyed by conversation id
     */
    private function marks(Collection $members): Collection
    {
        if (! app(ReplyMarks::class)->enabled()) {
            return collect();
        }

        return ReplyMark::query()->whereIn('conversation_id', $members->pluck('conversation_id'))
            ->whereNotIn('participant_id', $members->pluck('id'))
            ->toBase()->get(['conversation_id', 'message_id'])
            ->groupBy('conversation_id')
            ->map(fn (Collection $marks): Collection => $marks->map(fn (object $mark): int => (int) $mark->message_id));
    }

    private function kept(Participant $member, CarbonInterface $sent): bool
    {
        return ($member->conversation_cleared_at === null || $sent->gt($member->conversation_cleared_at))
            && ($member->conversation_deleted_at === null || $sent->gt($member->conversation_deleted_at));
    }

    /** Nobody owes an answer where they cannot write one. */
    private function canAnswer(Conversation $chat, Participant $member): bool
    {
        return ! $chat->isGroup() || $member->role !== ParticipantRole::PARTICIPANT
            || (bool) $chat->group?->allowsMembersToSendMessages();
    }

    /**
     * @param  Collection<int, Participant>  $members
     * @param  array<int|string, Waiting>  $waiting
     * @return array<int|string, Waiting>
     */
    private function withoutRequestsAndBlocked(Model $owner, Collection $members, array $waiting): array
    {
        if ($waiting === []) {
            return [];
        }

        $requests = Wirechat::messageRequestModelClass()::query()->pending()
            ->whereIn('conversation_id', array_keys($waiting))->pluck('conversation_id');
        foreach ($requests as $id) {
            unset($waiting[$id]);
        }

        $private = $members->filter(fn (Participant $member): bool => isset($waiting[$member->conversation_id])
            && $member->conversation->isPrivate())->pluck('conversation_id');
        $privacy = app(Privacy::class);

        if ($private->isEmpty() || ! $privacy->enabled()) {
            return $waiting;
        }

        $peers = Wirechat::participantModelClass()::query()->withoutGlobalScopes()
            ->whereIn('conversation_id', $private)->whereNotIn('id', $members->pluck('id'))
            ->with('participantable')->get();

        foreach ($peers as $peer) {
            $account = $peer->getRelationValue('participantable');

            if ($account instanceof Model && $privacy->blocked($owner, $account)) {
                unset($waiting[$peer->conversation_id]);
            }
        }

        return $waiting;
    }
}
