<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Events\ConversationStateChanged;
use Wirechat\Wirechat\Events\ParticipantStateChanged;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;

use function Illuminate\Support\defer;

/**
 * Tells open pages which parts of them are out of date.
 *
 * The models report changes here. They are gathered for one request or job, sent
 * once after the response, and not sent at all when their transaction rolls back.
 */
class LiveUpdates
{
    /** Pusher and Reverb take this many channels in one publish. */
    private const CHANNELS_PER_EVENT = 100;

    /** @var array<int|string, array<string, true>> scopes by conversation */
    private array $conversations = [];

    /** @var array<int|string, array<string, array<string, true>>> scopes by conversation and participant */
    private array $participants = [];

    /** @var array<int|string, bool> conversations of this request, true for groups */
    private array $created = [];

    public function conversationCreated(int|string $conversationId, bool $isGroup): void
    {
        $this->created[$conversationId] = $isGroup;
    }

    /**
     * Somebody became or stopped being a member, or their role changed.
     * Nobody listens to a conversation that did not exist before this request.
     * A new private chat is not announced either: the first message does that.
     */
    public function membership(Model $participant, bool $joinedOrLeft = true): void
    {
        $conversationId = $participant->getAttribute('conversation_id');
        $isNew = array_key_exists($conversationId, $this->created);

        if ($isNew && ! $this->created[$conversationId]) {
            return;
        }

        if (! $isNew) {
            $this->conversation($participant, $conversationId, 'members');
        }

        if ($joinedOrLeft) {
            $this->participant(
                $participant,
                (string) $participant->getAttribute('participantable_type'),
                $participant->getAttribute('participantable_id'),
                $conversationId,
                'membership',
            );
        }
    }

    /** A join request was made, approved or dismissed: admins and the requester see that. */
    public function joinRequest(Model $source, int|string|null $conversationId, string $requesterType, int|string|null $requesterId): void
    {
        $this->conversation($source, $conversationId, 'join-requests');
        $this->participant($source, $requesterType, $requesterId, $conversationId, 'join-request');
    }

    /** @var array<int|string, true> groups whose name or photo changed */
    private array $renamed = [];

    /** Something else in a chat's list row changed, for every member. */
    public function chatRow(Model $source, int|string|null $conversationId): void
    {
        $this->nameOrPhoto($source, $conversationId);
    }

    /** A group's name or photo changed, which every member sees in the chat list. */
    public function nameOrPhoto(Model $source, int|string|null $conversationId): void
    {
        // Members of a new group hear of it through membership().
        if ($conversationId === null || array_key_exists($conversationId, $this->created)) {
            return;
        }

        $this->afterCommit($source, function () use ($conversationId): void {
            $this->renamed[$conversationId] = true;
        });
    }

    /**
     * A person's status changed. It shows in their private chats and in the
     * member lists of their groups; only the fact is sent, never the text.
     */
    public function status(Model $source, Model $owner): void
    {
        $participants = Wirechat::participantModelClass()::query()->withoutGlobalScopes();
        $own = (clone $participants)->where('participantable_type', $owner->getMorphClass())->where('participantable_id', $owner->getKey())
            ->whereNull('exited_at')->pluck('conversation_id');

        if ($own->isEmpty()) {
            return;
        }

        $conversations = Wirechat::conversationModelClass()::query()->withoutGlobalScopes()->whereKey($own->all())
            ->toBase()->get(['id', 'type']);
        [$groups, $private] = $conversations->partition(fn (object $row): bool => $row->type === ConversationType::GROUP->value);

        foreach ($groups as $group) {
            $this->conversation($source, $group->id, 'status');
        }

        foreach ((clone $participants)->whereIn('conversation_id', $private->pluck('id'))->toBase()
            ->get(['conversation_id', 'participantable_type', 'participantable_id']) as $row) {
            $this->participant($source, (string) $row->participantable_type, $row->participantable_id, $row->conversation_id, 'details');
        }
    }

    /**
     * @param  Model  $source  the changed row, whose transaction decides whether this is sent
     */
    public function conversation(Model $source, int|string|null $conversationId, string $scope): void
    {
        if ($conversationId === null) {
            return;
        }

        $this->afterCommit($source, function () use ($conversationId, $scope): void {
            $this->conversations[$conversationId][$scope] = true;
        });
    }

    public function participant(Model $source, string $type, int|string|null $id, int|string|null $conversationId, string $scope): void
    {
        if ($type === '' || $id === null || $conversationId === null) {
            return;
        }

        $key = MorphClassResolver::encode($type).'.'.$id;

        $this->afterCommit($source, function () use ($key, $conversationId, $scope): void {
            $this->participants[$conversationId][$key][$scope] = true;
        });
    }

    /** Sends what was gathered. Runs on its own after the response or job. */
    public function flush(): void
    {
        [$conversations, $participants] = [$this->conversations, $this->participants];
        $renamed = $this->renamed;
        $this->conversations = $this->participants = $this->renamed = $this->created = [];

        // Members of one conversation may use different panels.
        $panels = array_filter(
            app(PanelRegistry::class)->all(),
            fn (Panel $panel): bool => $panel->hasLiveUpdates(),
        );

        foreach ($panels === [] ? [] : array_keys($renamed) as $conversationId) {
            foreach ($this->members($conversationId) as $member) {
                $participants[$conversationId][$member]['details'] = true;
            }
        }

        foreach ($panels as $panel) {
            foreach ($conversations as $conversationId => $scopes) {
                broadcast(new ConversationStateChanged($panel->getId(), $conversationId, array_keys($scopes)))->toOthers();
            }

            foreach ($participants as $conversationId => $recipients) {
                $byScopes = [];

                foreach ($recipients as $recipient => $scopes) {
                    $byScopes[implode(',', array_keys($scopes))][] = $recipient;
                }

                foreach ($byScopes as $scopes => $channels) {
                    foreach (array_chunk($channels, self::CHANNELS_PER_EVENT) as $chunk) {
                        broadcast(new ParticipantStateChanged($panel->getId(), $chunk, $conversationId, explode(',', $scopes)))->toOthers();
                    }
                }
            }
        }
    }

    /**
     * The channel names of those still in the conversation: not the ones who
     * left or were removed or banned.
     *
     * @return list<string>
     */
    private function members(int|string $conversationId): array
    {
        return Wirechat::participantModelClass()::query()
            ->where('conversation_id', $conversationId)
            ->toBase()
            ->get(['participantable_type', 'participantable_id'])
            ->map(fn (object $row): string => MorphClassResolver::encode((string) $row->participantable_type).'.'.$row->participantable_id)
            ->all();
    }

    private function afterCommit(Model $source, \Closure $remember): void
    {
        $source->getConnection()->afterCommit(function () use ($remember): void {
            $remember();

            // The name makes all changes of a request share one callback.
            defer(fn () => $this->flush(), 'wirechat.live-updates')->always();
        });
    }
}
