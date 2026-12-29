<?php

namespace Wirechat\Wirechat\Queries;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Enums\WaitingReplyDelay;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\AwaitingReply;
use Wirechat\Wirechat\Services\ChatArchive;
use Wirechat\Wirechat\Services\ContactLists;
use Wirechat\Wirechat\Services\ReplyMarks;
use Wirechat\Wirechat\Support\Enums\UnreadIndicatorType;
use Wirechat\Wirechat\Support\MarkedUnread;
use Wirechat\Wirechat\Support\Mute;

/**
 * The chat list as one viewer sees it: which chats, in which order, a page of
 * their ids at a time, and the models of the listed ones.
 *
 * A sort key is the stored updated_at, created_at and id of a chat, followed by
 * whether it waits for a reply while such chats lead the list.
 */
final readonly class ChatList
{
    /** Most rows the default order keeps: more than a tall screen shows, plus a page. */
    public const int WINDOW = 60;

    public function __construct(private Panel $panel, private Model $viewer) {}

    /** What the session keeps of a list is kept apart by panel, account and page or widget. */
    public static function sessionScope(?string $panelId, ?string $guard, ?Authenticatable $user, bool $widget): string
    {
        return hash('sha256', serialize([
            $panelId,
            $guard,
            $user instanceof Model ? $user->getMorphClass() : null,
            (string) ($user instanceof Model ? $user->getKey() : null),
            $widget,
        ]));
    }

    /** The text to search for, held to the field's limit. Null where the list has no search. */
    public static function search(mixed $value, bool $searches): ?string
    {
        return $searches && is_string($value) ? mb_substr($value, 0, 100) : null;
    }

    /**
     * The chats that wait for the viewer's reply long enough to lead the list,
     * judged at the given time, or now. `chats` is null while the viewer has this off.
     *
     * @return array{chats: array<int|string, int>|null, at: int|null, due: int|null}
     */
    public function waiting(?int $at): array
    {
        $delay = WaitingReplyDelay::from(Wirechat::settings($this->viewer)->waiting_reply_after)->seconds();

        if ($delay === null) {
            return ['chats' => null, 'at' => $at, 'due' => null];
        }

        $at ??= now()->getTimestamp();
        $due = app(AwaitingReply::class)->due($this->viewer, $delay, now()->setTimestamp($at));

        return ['chats' => array_flip($due['ids']), 'at' => $at, 'due' => $due['next']];
    }

    /**
     * The listed chats: membership, type, and search or deleted and blank conditions.
     *
     * @param  (Closure(Builder): Builder)|null  $search  null while nothing is searched for
     * @param  Collection<int, ContactList>  $lists  all of the viewer's lists
     */
    public function conversations(?Closure $search, ?ContactList $list, Collection $lists, bool $archive): Builder
    {
        $query = Wirechat::conversationModel()->newQuery();
        $query->whereHasParticipant($this->viewer->getKey(), $this->viewer->getMorphClass());
        $query->withoutClosedSelfChats();
        $query->listable();

        if ($search !== null) {
            $query = $search($query);
        } else {
            $query->withoutDeleted()->withoutBlanksExceptNewGroups();
        }

        if ($list !== null) {
            $contactLists = app(ContactLists::class);
            $query = $contactLists->filter($query, $contactLists->subtree($lists, $list->getKey()));
        }

        // A search finds archived chats too.
        if ($this->panel->hasChatArchive() && $search === null) {
            $query = app(ChatArchive::class)->constrain($query, $this->viewer, $archive);
        }

        return $this->panel->applyConversationsQueryModifier($query, $this->viewer);
    }

    /**
     * Narrows the listed chats to those whose people or group match the text.
     *
     * @param  Builder<Conversation>  $query
     * @param  Closure  $columnExists  as ParticipantSearch takes it
     * @return Builder<Conversation>
     */
    public function matching(Builder $query, string $text, Closure $columnExists): Builder
    {
        $viewer = $this->viewer;
        $search = new ParticipantSearch($this->panel->getSearchableAttributes(), $text, $columnExists);

        return $query->withDeleted()->where(function ($query) use ($viewer, $search, $text) {
            $query->whereHas('participants', function ($participants) use ($viewer, $search) {
                $participants->withoutParticipantable($viewer);
                $participants->whereHas('participantable', $search->apply(...));
            });

            $query->orWhere(function ($self) use ($viewer, $search) {
                $self->selfChats()
                    ->whereHas('participants', function ($participants) use ($viewer, $search) {
                        // The account type is known here. Only the peer branch
                        // needs Laravel to discover the possible morph types.
                        $participants->whereParticipantable($viewer)
                            ->whereHasMorph('participantable', [$viewer::class], $search->apply(...));
                    });
            });

            $query->orWhereHas('group', function ($group) use ($text) {
                $group->matchingText($text);
            });
        });
    }

    /**
     * @param  string  $table
     * @param  string  $field
     * @param  array<string, list<string>>|null  $columnCache
     *
     * @param-out array<string, list<string>>  $columnCache
     */
    public static function columnExists($table, $field, &$columnCache): bool
    {
        $columnCache[$table] ??= Schema::getColumnListing($table);

        return in_array($field, $columnCache[$table], true);
    }

    /**
     * The next page of ids, older than the cursor. It reads by the list's own
     * order, or continues the panel's order past the known ids.
     *
     * @param  Closure(): Builder  $conversations  the listed chats, built anew on each call
     * @param  array<int|string, int>|null  $waiting
     * @param  array<int, int|string>|null  $start  first key of the kept window
     * @param  array<int, int|string>|null  $after  key of the last row supplied
     * @param  array<int, int|string>  $known  ids already listed
     * @return array{ids: list<int|string>, more: bool, start: array<int, int|string>|null, after: array<int, int|string>|null}
     */
    public function page(Closure $conversations, ?array $waiting, int $size, ?array $start, ?array $after, array $known, bool $windowed): array
    {
        $table = Wirechat::conversationModelTable();
        $query = $conversations();
        $customOrder = ! empty($query->getQuery()->orders);
        $windows = ! $customOrder && $windowed;

        if (! $windows) {
            $start = null;
        }

        // Deterministic ordering for cursor paging (updated_at, created_at, id),
        // led by who waits for a reply while the viewer has that on.
        if (! $customOrder) {
            $this->orderByWaiting($query, $waiting, 'desc');
        }

        $query
            ->orderByDesc($table.'.updated_at')
            ->orderByDesc($table.'.created_at')
            ->orderByDesc($table.'.id');

        if ($start !== null) {
            $this->whereSortKey($query, $waiting, '<', '<=', $start);
        }

        // A panel may order by a joined column or expression that the time
        // cursor cannot represent. Continue in that order past the known ids.
        // With no ids left, such a list starts again from the top.
        if ($customOrder) {
            $query->when($known !== [], fn ($query) => $query->whereNotIn($table.'.id', $known));
        } elseif ($after !== null) {
            $this->whereSortKey($query, $waiting, '<', '<', $after);
        }

        $rows = $this->keys($query, $size + 1);

        // Every chat from the start of the window on is gone: show the newest.
        if ($rows->isEmpty() && $start !== null) {
            return $this->page($conversations, $waiting, $size, null, null, $known, $windowed);
        }

        $more = $rows->count() > $size;
        $rows = $rows->take($size)->values();

        // Paging past the window lets the newest rows go. newerStart() finds them again.
        if ($windows && $rows->count() > self::WINDOW) {
            $rows = $rows->slice(-self::WINDOW)->values();
            $start = $this->sortKey($rows->first(), $waiting);
        }

        $last = $rows->last();

        return [
            'ids' => $rows->pluck('id')->all(),
            'more' => $more,
            'start' => $start,
            'after' => $last ? $this->sortKey($last, $waiting) : $after,
        ];
    }

    /**
     * Where the window starts after a page above it came back. Null when the
     * list starts at the top again.
     *
     * @param  array<int|string, int>|null  $waiting
     * @param  array<int, int|string>  $start
     * @return array<int, int|string>|null
     */
    public function newerStart(Builder $query, ?array $waiting, array $start): ?array
    {
        $table = Wirechat::conversationModelTable();
        $this->orderByWaiting($query, $waiting, 'asc');
        $query->orderBy($table.'.updated_at')
            ->orderBy($table.'.created_at')
            ->orderBy($table.'.id');
        $this->whereSortKey($query, $waiting, '>', '>', $start);
        $newer = $this->keys($query, 11);

        // With a page or less above the window, the list starts at the top again.
        return $newer->count() > 10 ? $this->sortKey($newer[9], $waiting) : null;
    }

    /**
     * The models of the listed ids the viewer can still access, in list order.
     *
     * @param  array<int, int|string>  $ids
     * @param  array<int|string, int>|null  $waiting
     * @return EloquentCollection<int, Conversation>
     */
    public function hydrate(array $ids, ?array $waiting): EloquentCollection
    {
        $user = $this->viewer;
        $positions = array_flip($ids);
        $table = Wirechat::conversationModelTable();

        // Checked on every read: the user may have left a conversation since it was listed.
        $query = Wirechat::conversationModelClass()::query()
            ->whereIn($table.'.id', $ids)
            ->whereHasParticipant($user->getKey(), $user->getMorphClass())
            ->withoutClosedSelfChats();

        if ($this->panel->hasUnreadIndicator()) {
            if ($this->panel->getUnreadIndicatorType() === UnreadIndicatorType::Count) {
                $query->withUnreadCountFor($user);
            } else {
                $query->withUnreadExistsFor($user);
            }
        }

        if ($this->panel->hasReplyMarks()) {
            $query->addSelect(['viewer_owes_reply' => app(ReplyMarks::class)->owedBy($user)]);
        }

        $conversations = $query
            ->withLastMessageId()
            ->addSelect([
                'viewer_muted_until' => Mute::ofViewer($user),
                'viewer_marked_unread_at' => MarkedUnread::ofViewer($user),
            ])
            ->get()
            // Preserve the exact order of loaded ids (prevents swapping)
            ->sortBy(fn (Conversation $c) => $positions[$c->id] ?? PHP_INT_MAX)
            ->values();

        $conversations->filter(fn (Conversation $chat) => $chat->isGroup())->load([
            'group.cover' => fn ($q) => $q->select('id', 'url', 'attachable_type', 'attachable_id', 'file_path', 'mime_type'),
        ]);
        Wirechat::conversationModelClass()::loadListPreviews($conversations);

        // Set peer/auth participants without extra queries (participants already loaded)
        $conversations->each(function (Conversation $conversation) use ($user, $waiting) {
            if ($conversation->isPrivate() || $conversation->isSelf()) {
                $conversation->auth_participant = $conversation->participant($user);
                $conversation->peer_participant = $conversation->peerParticipant($user);
            }

            if (isset($waiting[$conversation->getKey()])) {
                $conversation->setAttribute('viewer_waiting', true);
            }
        });

        return $conversations;
    }

    /**
     * The sort key's first part as SQL, with its bindings.
     *
     * @param  array<int|string, int>|null  $waiting
     * @return array{0: string, 1: list<int|string>}
     */
    private function waitingRank(?array $waiting): array
    {
        $ids = array_keys($waiting ?? []);

        return $ids === [] ? ['0', []] : [
            'case when '.Wirechat::conversationModelTable().'.id in ('.implode(',', array_fill(0, count($ids), '?')).') then 1 else 0 end',
            $ids,
        ];
    }

    /**
     * Puts the chats that wait for a reply before all others, or after them when reading upwards.
     *
     * @param  array<int|string, int>|null  $waiting
     */
    private function orderByWaiting(Builder $query, ?array $waiting, string $direction): void
    {
        [$rank, $bindings] = $this->waitingRank($waiting);

        // A constant would be read as a column number, and orders nothing anyway.
        if ($bindings !== []) {
            $query->orderByRaw($rank.' '.($direction === 'asc' ? 'asc' : 'desc'), $bindings);
        }
    }

    /**
     * Discovery only reads the sort columns.
     *
     * @return Collection<int, \stdClass>|Collection<int, Model>
     */
    private function keys(Builder $query, int $limit): Collection
    {
        $table = Wirechat::conversationModelTable();

        // A cursor row is discarded immediately. Preserve host casts,
        // eager loads and afterQuery callbacks when a panel customizes it.
        $query->addSelect([$table.'.id', $table.'.updated_at', $table.'.created_at'])
            ->take($limit);

        return $query->getModel()::class === Conversation::class
            && ! $this->panel->hasConversationsQueryModifier()
            && $query->getEagerLoads() === []
            ? $query->toBase()->get()
            : $query->get()->toBase();
    }

    /**
     * The stored values, so a comparison matches the row they came from.
     *
     * @param  array<int|string, int>|null  $waiting
     * @return array<int, int|string>
     */
    private function sortKey(object $row, ?array $waiting): array
    {
        $value = fn (string $column) => (string) ($row instanceof Model ? $row->getRawOriginal($column) : $row->{$column});

        $key = [$value('updated_at'), $value('created_at'), $row->id];

        return $waiting === null ? $key : [...$key, isset($waiting[$row->id]) ? 1 : 0];
    }

    /**
     * @param  array<int|string, int>|null  $waiting
     * @param  array<int, int|string>  $key
     */
    private function whereSortKey(Builder $query, ?array $waiting, string $operator, string $idOperator, array $key): void
    {
        if ($waiting === null) {
            $this->whereTimeKey($query, $operator, $idOperator, $key);

            return;
        }

        [$rank, $bindings] = $this->waitingRank($waiting);
        $own = $key[3] ?? 0;

        $query->where(function (Builder $query) use ($operator, $idOperator, $key, $rank, $bindings, $own): void {
            $query->whereRaw("$rank $operator ?", [...$bindings, $own])
                ->orWhere(function (Builder $same) use ($operator, $idOperator, $key, $rank, $bindings, $own): void {
                    $same->whereRaw("$rank = ?", [...$bindings, $own]);
                    $this->whereTimeKey($same, $operator, $idOperator, $key);
                });
        });
    }

    /** @param  array<int, int|string>  $key */
    private function whereTimeKey(Builder $query, string $operator, string $idOperator, array $key): void
    {
        $table = Wirechat::conversationModelTable();
        [$updatedAt, $createdAt, $id] = $key;

        $query->where(function ($q) use ($table, $operator, $idOperator, $updatedAt, $createdAt, $id) {
            $q->where($table.'.updated_at', $operator, $updatedAt)
                ->orWhere(function ($q2) use ($table, $operator, $updatedAt, $createdAt) {
                    $q2->where($table.'.updated_at', '=', $updatedAt)
                        ->where($table.'.created_at', $operator, $createdAt);
                })
                ->orWhere(function ($q3) use ($table, $idOperator, $updatedAt, $createdAt, $id) {
                    $q3->where($table.'.updated_at', '=', $updatedAt)
                        ->where($table.'.created_at', '=', $createdAt)
                        ->where($table.'.id', $idOperator, $id);
                });
        });
    }
}
