<?php

namespace Wirechat\Wirechat\Queries;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Enums\LastSeenVisibility;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\Presence;
use Wirechat\Wirechat\Models\PresenceException;
use Wirechat\Wirechat\Support\MorphPairs;

/** One viewer's reciprocal privacy decisions for one status read. */
final class PresenceAudience
{
    /** @internal Each exception direction binds a type and a key, plus the viewer. */
    public const int BATCH_SIZE = 240;

    // At the small end of the contact benchmark even busy peers are
    // cheaper to probe directly than loading all of the viewer's rooms.
    private const int DIRECT_PEERS = 10;

    /** @var array<string, self> A peer's batch for this read only. */
    private array $batches = [];

    /** @var array<string, array<string, bool>>|null */
    private ?array $exceptions = null;

    /** @var array<int, array<string, true>> Peers who qualify in each direction. */
    private array $contacts = [];

    /**
     * @param  Collection<int, Model>  $peers
     * @param  Collection<string, Presence>  $rows
     */
    public function __construct(
        private readonly Model|Authenticatable $viewer,
        private readonly Collection $peers,
        private readonly Collection $rows,
    ) {}

    public function reciprocal(Model $peer): bool
    {
        return $this->viewer instanceof Model
            && $this->allows($peer, $this->viewer)
            && $this->allows($this->viewer, $peer);
    }

    /**
     * Single-person lookups use the host's public policy methods. Lists use
     * the rows and contact sets already collected for this audience.
     *
     * @param  (Closure(): LastSeenVisibility)|null  $visibility
     * @param  (Closure(): bool)|null  $contact
     */
    public function allows(
        Model $owner,
        Model|Authenticatable $peer,
        ?Closure $visibility = null,
        ?Closure $contact = null,
    ): bool {
        $from = self::key($owner);
        $to = self::key($peer);
        if ($from === $to) {
            return true;
        }

        $batch = $this->batchFor($from === self::key($this->viewer) ? $to : $from);
        if ($batch === null) {
            return false;
        }
        $batch->exceptions ??= $batch->loadExceptions();

        if (isset($batch->exceptions[$from][$to])) {
            return $batch->exceptions[$from][$to];
        }
        $rule = $visibility ? $visibility() : ($this->rows->get($from)->visibility ?? LastSeenVisibility::EVERYBODY);

        return match ($rule) {
            LastSeenVisibility::EVERYBODY => true,
            LastSeenVisibility::CONTACTS => $contact ? $contact() : $this->hasContact($owner, $peer),
            LastSeenVisibility::NOBODY => false,
        };
    }

    public function hasContact(Model $owner, Model|Authenticatable $peer): bool
    {
        $outgoing = self::key($owner) === self::key($this->viewer);
        if (! $outgoing && self::key($peer) !== self::key($this->viewer)) {
            return false;
        }
        $key = self::key($outgoing ? $peer : $owner);
        $batch = $this->batchFor($key);
        if ($batch === null) {
            return false;
        }
        $contacts = $batch->contacts[(int) $outgoing] ??= $batch->loadContacts($outgoing);

        return isset($contacts[$key]);
    }

    public static function key(Model|Authenticatable $user): string
    {
        return $user->getMorphClass().'|'.$user->getKey();
    }

    // Only online group members need a privacy decision. In a large audience
    // don't query the exceptions or either contact direction for untouched batches.
    private function batchFor(string $key): ?self
    {
        if ($this->peers->count() <= self::BATCH_SIZE) {
            return $this->peers->isEmpty() ? null : $this;
        }

        if ($this->batches === []) {
            foreach ($this->peers->chunk(self::BATCH_SIZE) as $people) {
                $batch = new self($this->viewer, $people, $this->rows);
                foreach ($people as $peer) {
                    $this->batches[self::key($peer)] = $batch;
                }
            }
        }

        return $this->batches[$key] ?? null;
    }

    /** @return array<string, array<string, bool>> */
    private function loadExceptions(): array
    {
        $exceptions = PresenceException::query()
            ->where(function ($query) {
                $query->where('owner_type', $this->viewer->getMorphClass())->where('owner_id', $this->viewer->getKey());
                MorphPairs::constrain($query, $this->peers, 'peer');
            })->orWhere(function ($query) {
                $query->where('peer_type', $this->viewer->getMorphClass())->where('peer_id', $this->viewer->getKey());
                MorphPairs::constrain($query, $this->peers, 'owner');
            })->toBase()->get(['owner_type', 'owner_id', 'peer_type', 'peer_id', 'allowed']);

        $rules = [];
        foreach ($exceptions as $exception) {
            $rules[$exception->owner_type.'|'.$exception->owner_id][$exception->peer_type.'|'.$exception->peer_id] = (bool) $exception->allowed;
        }

        return $rules;
    }

    /**
     * A contact is directional. An incoming request must have been accepted.
     * With no incoming request, the owner must have posted in the private chat.
     *
     * The viewer and peer must share a room. Check the author on the requested
     * side of that pair and return just the peer keys, without an ID list in PHP.
     *
     * @return array<string, true>
     */
    private function loadContacts(bool $outgoing): array
    {
        $participant = Wirechat::participantModel();
        $mine = $participant->newQueryWithoutScopes()
            ->whereParticipantable($this->viewer)
            ->whereHas('conversation', fn ($query) => $query->withoutGlobalScopes()->where('type', 'private'))
            ->select('conversation_id');

        $requests = Wirechat::messageRequestModelClass()::query()
            ->whereColumn('conversation_id', $participant->qualifyColumn('conversation_id'))
            ->whereColumn('recipient_type', $participant->qualifyColumn('participantable_type'))
            ->whereColumn('recipient_id', $participant->qualifyColumn('participantable_id'));
        $messages = Wirechat::messageModelClass()::withoutGlobalScopes()
            ->whereColumn('conversation_id', $participant->qualifyColumn('conversation_id'))
            ->whereColumn('participant_id', $participant->getQualifiedKeyName());
        $participated = fn ($query) => $query
            ->whereExists((clone $requests)->where('status', MessageRequestStatus::ACCEPTED))
            ->orWhere(fn ($chat) => $chat->whereNotExists($requests)->whereExists($messages));

        if ($outgoing) {
            $mine->where($participated);
        }

        $peers = $participant->newQueryWithoutScopes();
        if ($this->peers->count() <= self::DIRECT_PEERS) {
            MorphPairs::constrain($peers, $this->peers, 'participantable');
            $peers->whereExists(fn ($query) => $query->fromSub($mine, 'viewer_chats')
                ->whereColumn('viewer_chats.conversation_id', $participant->qualifyColumn('conversation_id')));
        } else {
            // Test the outer membership against the requested people. Two
            // top-level IN lists can seek every combination of room and peer.
            $peers->whereIn('conversation_id', $mine)
                ->whereExists(function ($query) {
                    MorphPairs::constrain($query->selectRaw('1'), $this->peers, 'participantable');
                });
        }
        if (! $outgoing) {
            $peers->where($participated);
        }

        $contacts = [];
        foreach ($this->membershipKeys($peers) as $peer) {
            $contacts[$peer->participantable_type.'|'.$peer->participantable_id] = true;
        }

        return $contacts;
    }

    /**
     * The built-in participant stores these keys verbatim. Keep custom casts
     * and accessors on the Eloquent path when a host supplies the model.
     *
     * @param  Builder<Participant>  $members
     */
    private function membershipKeys(Builder $members): Collection
    {
        if ($members->getModel()::class === Participant::class) {
            return $members->toBase()->get(['participantable_type', 'participantable_id']);
        }

        return $members->get();
    }
}
