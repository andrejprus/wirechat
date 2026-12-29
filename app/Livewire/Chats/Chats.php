<?php

namespace Wirechat\Wirechat\Livewire\Chats;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\Component;
use Wirechat\Wirechat\Enums\WaitingReplyDelay;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\ChatRowActions;
use Wirechat\Wirechat\Livewire\Concerns\ChecksForChanges;
use Wirechat\Wirechat\Livewire\Concerns\FiltersByContactList;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithUI;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\RemembersListDepth;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ParticipantSearch;
use Wirechat\Wirechat\Queries\RecordingPreviews;
use Wirechat\Wirechat\Services\AwaitingReply;
use Wirechat\Wirechat\Services\ChatArchive;
use Wirechat\Wirechat\Services\ContactLists;
use Wirechat\Wirechat\Services\ReplyMarks;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\UnreadIndicatorType;
use Wirechat\Wirechat\Support\MarkedUnread;
use Wirechat\Wirechat\Support\Mute;
use Wirechat\Wirechat\Support\ParticipantChannel;
use Wirechat\Wirechat\View\Composers\ChatsHeader;
use Wirechat\Wirechat\View\Composers\ConversationList;

/**
 * @property-read Authenticatable|null $auth
 * @property-read array $listHeader
 * @property-read array $listActionIcons
 * @property-read bool $showsListHeader
 * @property-read bool $publishedLoadMore
 * @property-read Collection<int, Conversation> $conversations
 * @property int|string|null $selectedConversationId
 * @property array<int, int|string> $conversationIds
 */
class Chats extends Component
{
    use ChatRowActions;
    use ChecksForChanges;
    use FiltersByContactList;
    use HasPanel, InteractsWithUI, Widget;
    use ReceivesLiveUpdates;
    use RemembersListDepth;

    /** Most rows the default order keeps: more than a tall screen shows, plus a page. */
    private const int WINDOW = 60;

    /** Kept in the session: on the full page, opening a chat mounts this list again. */
    #[Session(key: 'wirechat_chats_search:{searchSessionScope}')]
    #[FlatInput]
    public $search;

    /**
     * Store ONLY ids (no models) to avoid ModelSynth refetching.
     *
     * @var array<int,int|string>
     */
    #[Locked]
    public array $conversationIds = [];

    #[Locked]
    public bool $canLoadMore = false;

    #[FlatInput]
    public $selectedConversationId;

    #[Locked]
    public ?string $pendingInviteToken = null;

    #[Locked]
    public ?string $pendingInvitePanel = null;

    /** @var int|string|null */
    #[Locked]
    public $pendingConversationId = null;

    #[Locked]
    public ?string $pendingConversationPanel = null;

    // The cursor belongs to the last row supplied by the server.
    #[Locked]
    public ?string $cursorUpdatedAt = null;

    #[Locked]
    public ?string $cursorCreatedAt = null;

    /** @var int|string|null */
    #[Locked]
    public $cursorId = null;

    /** Whether the last row waited for a reply, while such chats lead the list. */
    #[Locked]
    public int $cursorRank = 0;

    /**
     * Sort key of the first kept row once newer rows have left the list;
     * null while the list still starts at the top.
     *
     * @var array<int, int|string>|null
     */
    #[Locked]
    public ?array $windowStart = null;

    /** When the list was last read anew: who waits for a reply is judged at this time. */
    #[Locked]
    public ?int $waitingAt = null;

    /** When the next chat will have waited long enough, for the browser to ask again. */
    #[Locked]
    public ?int $waitingDue = null;

    /** @var array<int|string, int>|false|null Null while the member has this off. */
    private array|false|null $waiting = false;

    #[Locked]
    public ?bool $createChatAction = null;

    #[Locked]
    public ?bool $chatsSearch = null;

    /** @var array<string, bool> Explicit host choices survive panel changes. */
    #[Locked]
    public array $featureOverrides = [];

    private bool $featuresRestored = false;

    #[Locked]
    public ?bool $redirectToHomeAction = null;

    #[Locked]
    public ?string $heading = '';

    /** How many chats the next reload from the top fetches, so a refresh keeps those loaded. */
    protected int $reloadDepth = 0;

    #[Locked]
    public ?string $headerSignature = null;

    /** Only the package list with both paging boundaries opts into append. */
    #[Locked]
    public ?string $rowsSignature = null;

    private int $previousDepth = 0;

    /** An explicit cursor reload or removal can have settled an empty window. */
    private bool $windowResolved = false;

    private bool $removingRows = false;

    /** Labels already checked for this append request, including the new rows. */
    private array $appendLabels = [];

    private bool $headingResolved = false;

    /** Set once this request has reloaded the list for a notification. */
    private bool $notificationHandled = false;

    /** Preserve a host render()'s own collection on root renders only. */
    private ?iterable $rootConversations = null;

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);

        $panel = Wirechat::getPanel($this->resolvePanelId());
        $this->featureOverrides = array_filter([
            'chatsSearch' => $this->chatsSearch,
            'createChatAction' => $this->createChatAction,
            'redirectToHomeAction' => $this->redirectToHomeAction,
        ], fn ($value) => $value !== null);
        // A literal title survives hydration. A typed null reverts to the
        // empty default. Subclasses can still set their own title after mount.
        if (static::class === self::class && ($this->heading === '' || $this->heading === null)) {
            $this->featureOverrides['panelHeading'] = $this->heading !== null;
        }
        $this->chatsSearch ??= $panel?->hasChatsSearch();
        $this->normalizeSearch();

        $selected = request()->route('conversation') ?? request()->conversation;
        $this->selectedConversationId = $selected instanceof Conversation ? $selected->getKey() : $selected;
        $this->updatedSelectedConversationId();

        $this->pendingInviteToken = null;
        $this->pendingInvitePanel = null;
        $this->pendingConversationId = null;
        $this->pendingConversationPanel = null;
        if ($panel && session()->hasAny(['wirechat_pending_invite_token', 'wirechat_pending_conversation_id'])) {
            // The trait's mount check normally runs after this method.
            $this->initializePanel($this->panel);
            $this->consumeHandoffs($panel);
        }

        $this->conversationIds = [];
        $this->cursorUpdatedAt = null;
        $this->cursorCreatedAt = null;
        $this->cursorId = null;
        $this->windowStart = null;
        $this->canLoadMore = false;

        // The rows are read by the first render. The panel's check also runs after this method.
        if ($panel !== null) {
            $this->initializePanel($this->panel);
            $this->noteMountedDigest();
        }
    }

    /** A page may render more than one panel. Leave another panel's handoff intact. */
    private function consumeHandoffs(Panel $panel): void
    {
        $panelId = $panel->getId();
        if (session('wirechat_pending_invite_panel', $panelId) === $panelId) {
            $token = session()->pull('wirechat_pending_invite_token');
            $this->pendingInvitePanel = session()->pull('wirechat_pending_invite_panel');
            $this->pendingInviteToken = is_string($token) && $panel->hasGroupInvitations() ? $token : null;
        }

        if (session('wirechat_pending_conversation_panel', $panelId) === $panelId) {
            $id = session()->pull('wirechat_pending_conversation_id');
            $this->pendingConversationPanel = session()->pull('wirechat_pending_conversation_panel');
            $this->pendingConversationId = is_int($id) || is_string($id) ? $id : null;
        }
    }

    /** A subclass may read the current options directly after parent::hydrate(). */
    public function hydrate()
    {
        $this->hydrateFeatureOverrides();
    }

    public function hydrateFeatureOverrides(): void
    {
        if ($this->featuresRestored) {
            return;
        }

        abort_unless(auth()->check(), 401);

        // Resolve search before actions. initialize() fills the header defaults at render.
        $this->chatsSearch = $this->featureOverrides['chatsSearch'] ?? $this->panel()?->hasChatsSearch();
        $this->createChatAction = $this->featureOverrides['createChatAction'] ?? null;
        $this->redirectToHomeAction = $this->featureOverrides['redirectToHomeAction'] ?? null;

        if (! $this->chatsSearch && $this->search !== null) {
            $this->search = null;
            $this->hardRefresh();
        }
        $this->featuresRestored = true;
    }

    public function updatedSelectedConversationId(): void
    {
        if (! is_string($this->selectedConversationId) && ! is_int($this->selectedConversationId)) {
            $this->selectedConversationId = null;
        }
    }

    /**
     * Livewire reads the session before mount. Resolve the panel guard even
     * then, and keep dots in host identifiers out of Laravel's session paths.
     */
    #[Computed(cache: false)]
    public function searchSessionScope(): string
    {
        $guard = $this->wirechatGuard();
        $user = $guard === null ? null : auth($guard)->user();

        return hash('sha256', serialize([
            Wirechat::getPanel($this->resolvePanelId())?->getId(),
            $guard,
            $user?->getMorphClass(),
            (string) $user?->getKey(),
            $this->widget,
        ]));
    }

    protected function resolvePanelId(): ?string
    {
        if ($this->panel instanceof Panel) {
            return $this->panel->getId();
        }

        return $this->panel ?: Wirechat::getDefaultPanel()?->getId();
    }

    #[\Override]
    public function getListeners(): array
    {
        $user = $this->auth;
        $listeners = [];

        if ($this->panel() === null) {
            \Log::warning('Wirechat: No panels registered in Chat Component');

            return $listeners;
        }

        if (! $user || ! $this->panel()->hasBroadcasting()) {
            return $listeners;
        }

        $channelName = ParticipantChannel::for($this->panel()->getId(), $user);
        $listeners["echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\NotifyParticipant"] = 'refreshComponent';

        if ($this->panel()->hasDeleteAnyMessageInPrivateChats()) {
            $listeners["echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\MessageDeleted"] = 'refreshComponent';
        }

        if ($this->panel()->hasMessageRequests()) {
            $listeners["echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\MessageRequestUpdated"] = 'refreshComponent';
        }

        return $listeners;
    }

    #[Computed]
    public function auth()
    {
        return auth()->user();
    }

    /** A compact panel can omit the entire header, including the requests menu. */
    #[Computed]
    protected function showsListHeader(): bool
    {
        return $this->createChatAction || $this->chatsSearch || $this->redirectToHomeAction
            || ! empty($this->heading) || $this->panel()->hasSettings();
    }

    /** Share this request's badge and policy checks with a possible root fallback. */
    #[Computed]
    protected function listHeader(): array
    {
        return ChatsHeader::values($this);
    }

    /** Published headers may supply their own actions and never request these icons. */
    #[Computed]
    protected function listActionIcons(): array
    {
        return ChatsHeader::actionIcons($this);
    }

    /** A published wire:click must not implicitly target just the button's island. */
    #[Computed]
    protected function publishedLoadMore(): bool
    {
        return ! ConversationList::usesPackageButton();
    }

    public function pendingMessageRequestsCount(): int
    {
        $user = $this->auth;

        if (! $user || ! $this->panel()->hasMessageRequests()) {
            return 0;
        }

        // Keep status beside each identity so the planner can use the
        // recipient/status and sender/status indexes independently.
        return Wirechat::messageRequestModelClass()::query()
            ->whereHas('conversation')
            ->pendingInvolving($user)
            ->count();
    }

    /** Requests waiting for this user's answer, which the header announces. */
    public function incomingMessageRequestsCount(): int
    {
        $user = $this->auth;

        if (! $user || ! $this->panel()->hasMessageRequests()) {
            return 0;
        }

        return Wirechat::messageRequestModelClass()::query()
            ->whereHas('conversation')
            ->pending()
            ->whereRecipient($user)
            ->count();
    }

    /**
     * Computed conversations:
     * - avoids ModelSynth per-model refetch
     * - stable "load more" via cursor paging
     */
    #[Computed]
    public function conversations()
    {
        if (! $this->windowResolved && $this->conversationIds === []) {
            $this->loadConversationIds();
        } elseif (! $this->windowResolved && $this->needsCurrentMatches()) {
            $remaining = $this->removingRows ? $this->conversationIds : null;
            $this->reloadFrom($this->windowStart, count($this->conversationIds));
            if ($remaining !== null) {
                // A removal can drop other hidden rows, but must not insert a replacement.
                $this->conversationIds = array_values(array_intersect($this->conversationIds, $remaining));
            }
        }

        if (empty($this->conversationIds)) {
            return collect();
        }

        return $this->hydrateConversations($this->conversationIds);
    }

    /**
     * The models of the listed ids the viewer can still access, in list order.
     *
     * @param  array<int, int|string>  $ids
     * @return EloquentCollection<int, Conversation>
     */
    private function hydrateConversations(array $ids): EloquentCollection
    {
        $user = $this->auth;
        $positions = array_flip($ids);
        $table = Wirechat::conversationModelTable();

        // Checked on every render: the user may have left a conversation since it was listed.
        $conversationQuery = Wirechat::conversationModelClass()::query()
            ->whereIn($table.'.id', $ids)
            ->whereHasParticipant($user->getKey(), $user->getMorphClass())
            ->withoutClosedSelfChats();

        if ($this->panel()->hasUnreadIndicator()) {
            if ($this->panel()->getUnreadIndicatorType() === UnreadIndicatorType::Count) {
                $conversationQuery->withUnreadCountFor($user);
            } else {
                $conversationQuery->withUnreadExistsFor($user);
            }
        }

        if ($this->panel()->hasReplyMarks()) {
            $conversationQuery->addSelect(['viewer_owes_reply' => app(ReplyMarks::class)->owedBy($user)]);
        }

        $conversations = $conversationQuery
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
        $conversations->each(function (Conversation $conversation) use ($user) {
            if ($conversation->isPrivate() || $conversation->isSelf()) {
                $conversation->auth_participant = $conversation->participant($user);
                $conversation->peer_participant = $conversation->peerParticipant($user);
            }
        });

        foreach ($conversations as $conversation) {
            if (isset($this->waitingChats()[$conversation->getKey()])) {
                $conversation->setAttribute('viewer_waiting', true);
            }
        }

        return $conversations;
    }

    /**
     * The chats that wait for the viewer's reply long enough to lead the list,
     * read once per request. Null while the viewer has this turned off.
     *
     * @return array<int|string, int>|null keyed by conversation id
     */
    private function waitingChats(): ?array
    {
        if ($this->waiting !== false) {
            return $this->waiting;
        }

        $user = $this->auth;
        $delay = $user instanceof Model ? WaitingReplyDelay::from(Wirechat::settings($user)->waiting_reply_after)->seconds() : null;

        if ($delay === null) {
            $this->waitingDue = null;

            return $this->waiting = null;
        }

        $this->waitingAt ??= now()->getTimestamp();
        $due = app(AwaitingReply::class)->due($user, $delay, now()->setTimestamp($this->waitingAt));
        $this->waitingDue = $due['next'];

        return $this->waiting = array_flip($due['ids']);
    }

    /**
     * The sort key's first part as SQL, with its bindings.
     *
     * @return array{0: string, 1: list<int|string>}
     */
    private function waitingRank(): array
    {
        $ids = array_keys($this->waitingChats() ?? []);

        return $ids === [] ? ['0', []] : [
            'case when '.Wirechat::conversationModelTable().'.id in ('.implode(',', array_fill(0, count($ids), '?')).') then 1 else 0 end',
            $ids,
        ];
    }

    /** Puts the chats that wait for a reply before all others, or after them when reading upwards. */
    private function orderByWaiting(Builder $query, string $direction): void
    {
        [$rank, $bindings] = $this->waitingRank();

        // A constant would be read as a column number, and orders nothing anyway.
        if ($bindings !== []) {
            $query->orderByRaw($rank.' '.($direction === 'asc' ? 'asc' : 'desc'), $bindings);
        }
    }

    /**
     * Cursor-based IDs paging:
     * Appends older conversations; does not reshuffle existing items.
     */
    protected function loadConversationIds(): void
    {
        $auth = auth()->user();
        abort_if(! $auth instanceof Model, 401);

        $table = Wirechat::conversationModelTable();
        $perPage = max(10, $this->reloadDepth);
        $this->reloadDepth = 0;

        $baseQuery = $this->conversationsQuery($auth);
        $customOrder = ! empty($baseQuery->getQuery()->orders);
        $windowed = ! $customOrder && $this->windowed();
        if (! $windowed) {
            $this->windowStart = null;
        }

        // deterministic ordering for cursor paging (3-tuple: updated_at, created_at, id),
        // led by who waits for a reply while the viewer has that on
        if (! $customOrder) {
            $this->orderByWaiting($baseQuery, 'desc');
        }

        $baseQuery
            ->orderByDesc($table.'.updated_at')
            ->orderByDesc($table.'.created_at')
            ->orderByDesc($table.'.id');

        if ($this->windowStart !== null) {
            $this->whereSortKey($baseQuery, '<', '<=', $this->windowStart);
        }

        // A panel may order by a joined column or expression that the time
        // cursor cannot represent. Continue in that order past the known ids.
        // With no ids left, such a list starts again from the top.
        if ($customOrder) {
            $baseQuery->when($this->conversationIds !== [], fn ($query) => $query->whereNotIn($table.'.id', $this->conversationIds));
        } elseif ($this->cursorUpdatedAt !== null && $this->cursorCreatedAt !== null && $this->cursorId !== null) {
            $this->whereSortKey($baseQuery, '<', '<', [$this->cursorUpdatedAt, $this->cursorCreatedAt, $this->cursorId, $this->cursorRank]);
        }

        $rows = $this->conversationKeys($baseQuery, $perPage + 1);

        // Every chat from the start of the window on is gone: show the newest.
        if ($rows->isEmpty() && $this->windowStart !== null) {
            $this->windowStart = null;
            $this->cursorUpdatedAt = $this->cursorCreatedAt = $this->cursorId = null;
            $this->reloadDepth = $perPage;
            $this->loadConversationIds();

            return;
        }

        $this->canLoadMore = $rows->count() > $perPage;

        $rows = $rows->take($perPage)->values();

        // Paging past the window lets the newest rows go. loadNewer() reads them again.
        if ($windowed && $rows->count() > self::WINDOW) {
            $rows = $rows->slice(-self::WINDOW)->values();
            $this->windowStart = $this->sortKey($rows->first());
        }

        $newIds = $rows->pluck('id')->all();

        // Append only; stable
        $this->conversationIds = array_values(array_unique([
            ...$this->conversationIds,
            ...$newIds,
        ]));

        // Update cursor
        $last = $rows->last();
        if ($last) {
            [$this->cursorUpdatedAt, $this->cursorCreatedAt, $this->cursorId] = $this->sortKey($last);
            $this->cursorRank = $this->sortKey($last)[3] ?? 0;
        }
    }

    /** The listed chats: membership, type and search or deleted/blank conditions. */
    private function conversationsQuery(Model $auth): Builder
    {
        $baseQuery = Wirechat::conversationModel()->newQuery();
        $baseQuery->whereHasParticipant($auth->getKey(), $auth->getMorphClass());
        $baseQuery->withoutClosedSelfChats();
        $baseQuery->listable();

        if ($this->hasSearchTerm()) {
            $baseQuery = $this->applySearchConditions($baseQuery);
        } else {
            $baseQuery->withoutDeleted()->withoutBlanksExceptNewGroups();
        }

        if ($list = $this->activeContactList()) {
            $lists = app(ContactLists::class);
            $baseQuery = $lists->filter($baseQuery, $lists->subtree($this->contactLists, $list->getKey()));
        }

        // A search finds archived chats too.
        if ($this->panel()->hasChatArchive() && ! $this->hasSearchTerm()) {
            $baseQuery = app(ChatArchive::class)->constrain($baseQuery, $auth, $this->showingArchive());
        }

        return $this->panel()->applyConversationsQueryModifier($baseQuery, $auth);
    }

    /**
     * Discovery only reads the sort columns.
     *
     * @return Collection<int, \stdClass>|Collection<int, Model>
     */
    private function conversationKeys(Builder $query, int $limit): Collection
    {
        $table = Wirechat::conversationModelTable();

        // A cursor row is discarded immediately. Preserve host casts,
        // eager loads and afterQuery callbacks when a panel customizes it.
        $query->addSelect([$table.'.id', $table.'.updated_at', $table.'.created_at'])
            ->take($limit);

        return $query->getModel()::class === Conversation::class
            && ! $this->panel()->hasConversationsQueryModifier()
            && $query->getEagerLoads() === []
            ? $query->toBase()->get()
            : $query->get()->toBase();
    }

    /**
     * The stored values, so a comparison matches the row they came from.
     *
     * @return array<int, int|string>
     */
    private function sortKey(object $row): array
    {
        $value = fn (string $column) => (string) ($row instanceof Model ? $row->getRawOriginal($column) : $row->{$column});

        $key = [$value('updated_at'), $value('created_at'), $row->id];
        $waiting = $this->waitingChats();

        return $waiting === null ? $key : [...$key, isset($waiting[$row->id]) ? 1 : 0];
    }

    /** @param  array<int, int|string>  $key */
    private function whereSortKey(Builder $query, string $operator, string $idOperator, array $key): void
    {
        if ($this->waitingChats() === null) {
            $this->whereTimeKey($query, $operator, $idOperator, $key);

            return;
        }

        [$rank, $bindings] = $this->waitingRank();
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

    /** Custom orders, subclasses and published list views keep every loaded row. */
    private function windowed(): bool
    {
        return static::class === self::class
            && ! $this->panel()->hasConversationsQueryModifier()
            && ConversationList::usesPackageViews();
    }

    private function hasSearchTerm(): bool
    {
        return trim($this->search ?? '') !== '';
    }

    /** A search or host filter can change on a field the displayed preview does not include. */
    private function needsCurrentMatches(): bool
    {
        return $this->hasSearchTerm() || $this->activeContactList() !== null || $this->showingArchive() || $this->panel()->hasConversationsQueryModifier();
    }

    public function loadMore(): void
    {
        if (! $this->canLoadMore) {
            return;
        }

        $loaded = count($this->conversationIds);
        $nextDepth = $loaded + 10;
        if ($this->windowStart !== null || ($nextDepth > self::WINDOW && $this->windowed())) {
            // Read the window again from its start: the whole of it renders.
            $this->reloadFrom($this->windowStart, $nextDepth);
        } else {
            $this->previousDepth = $loaded;
            if ($this->needsCurrentMatches()) {
                // Published lists and custom orders also need a current prefix.
                $this->reloadFrom(null, $nextDepth);
            } else {
                $this->loadConversationIds();
                unset($this->conversations);
            }
        }
        $this->refreshResults('loadMore');
    }

    /** Bring back a page of the rows that paging further down dropped. */
    public function loadNewer(): void
    {
        $auth = auth()->user();
        abort_if(! $auth instanceof Model, 401);

        if ($this->windowStart === null) {
            return;
        }

        $table = Wirechat::conversationModelTable();
        $query = $this->conversationsQuery($auth);
        $this->orderByWaiting($query, 'asc');
        $query->orderBy($table.'.updated_at')
            ->orderBy($table.'.created_at')
            ->orderBy($table.'.id');
        $this->whereSortKey($query, '>', '>', $this->windowStart);
        $newer = $this->conversationKeys($query, 11);

        // With a page or less above the window, the list starts at the top again.
        $this->reloadFrom(
            $newer->count() > 10 ? $this->sortKey($newer[9]) : null,
            min(self::WINDOW, count($this->conversationIds) + 10),
        );
        $this->refreshResults('loadNewer');
    }

    /** @param  array<int, int|string>|null  $start */
    private function reloadFrom(?array $start, int $depth): void
    {
        // The same list read again, so the same moment decides who waits.
        $waitingAt = $this->waitingAt;
        $this->hardRefresh();
        $this->waitingAt = $waitingAt;
        $this->windowStart = $start;
        $this->reloadDepth = $depth;
        $this->loadConversationIds();
        $this->windowResolved = true;
    }

    /** A root may supply a custom iterable. Only a verified page uses the computed collection. */
    protected function conversationRowsData(bool $append): array
    {
        if ($append) {
            $conversations = $this->conversations->slice($this->previousDepth);
            $this->skipRender();
        } else {
            $conversations = $this->rootConversations ?? $this->conversations;
        }

        $labels = $append ? $this->appendLabels : RecordingPreviews::labels($conversations, $this->auth, $this->panel());

        // An older published root, results or list may have no paging markers.
        $signed = $this->canLoadMore && static::class === self::class
            && ! $this->panel()->hasConversationsQueryModifier() && ConversationList::usesPackageViews();
        // The signature and the rows show the same statuses: they are read once.
        $statuses = $signed ? ConversationList::statuses($this, $conversations) : null;
        $this->rowsSignature = $signed
            ? ConversationList::signature($this, $conversations, $labels, $append ? $this->rowsSignature : null, $statuses)
            : null;

        return ['conversations' => $conversations, 'wirechatRecordingLabels' => $labels]
            + ($signed ? ['wirechatStatuses' => $statuses] : []);
    }

    public function updatedSearch($value): void
    {
        $this->normalizeSearch();

        // Other results: start again from the first page.
        $this->hardRefresh();
        $this->refreshResults('$commit');
    }

    /** Search, paging and notifications use the ordinary component request queue. */
    private function refreshResults(string ...$methods): void
    {
        $updates = in_array('$commit', $methods, true) ? ['search', 'selectedConversationId'] : ['selectedConversationId'];
        if ($this->requestCanRenderIsland($methods, $updates)) {
            $this->renderResults();
        }
    }

    private function renderResults(): void
    {
        if (static::class !== self::class || $this->headerSignature === null
            || $this->publishedLoadMore || ! ChatsHeader::canKeepHeader()) {
            return;
        }

        $this->initialize();
        if ($this->headerSignature !== ChatsHeader::signature($this)) {
            return;
        }

        // A listed chat is no longer accessible. Forget its id and replace the
        // whole list once, so later pages can render the island again.
        if ($this->conversations->count() !== count($this->conversationIds)) {
            $this->conversationIds = $this->conversations->map(fn (Conversation $chat) => $chat->getKey())->all();

            return;
        }

        // A participant count alone misses a hidden message, a remote edit or
        // a peer rename. Compare the freshly authorized prefix before retaining it.
        if ($this->previousDepth > 0 && $this->previousDepth < count($this->conversationIds)
            && $this->rowsSignature !== null && ! $this->panel()->hasConversationsQueryModifier()
            && ConversationList::usesPackageViews()) {
            $prefix = $this->conversations->take($this->previousDepth);
            $labels = RecordingPreviews::labels($this->conversations, $this->auth, $this->panel());
            if ($this->rowsSignature === ConversationList::signature($this, $prefix, $labels)) {
                $this->appendLabels = $labels;
                $this->renderIsland('conversation-rows', mode: 'append', with: ['appendPage' => true]);
                $this->renderIsland('conversation-more');

                return;
            }

            // Filtered paging has already resolved the full ordered key window.
            if (! $this->hasSearchTerm()) {
                $this->refreshLoadedChats();
            }
        }

        $this->renderIsland('conversation-results', with: ['onlyResults' => true]);
    }

    protected function wirechatViewData(array $data): array
    {
        // A missing compiled island can make Livewire call render() just to
        // resolve the parent path. Only an actual root replaces the header.
        // A visible header records its inputs in its own composer. A deliberately
        // absent header must also detect a change that would bring it back.
        $this->headerSignature = $this->showsListHeader ? null : ChatsHeader::signature($this);
        $this->rowsSignature = null;
        $this->rootConversations = $data['conversations'] ?? null;

        return ['changesUrl' => $this->changesUrl(), 'changesDigest' => $this->mountedDigest, 'changesChannels' => $this->changesChannels()];
    }

    /** Published roots without this include retain their ordinary render. */
    protected function conversationResults(bool $onlyResults): array
    {
        if ($onlyResults) {
            $this->skipRender();
        }

        return [
            'conversations' => $this->rootConversations ?? $this->conversations,
            'searching' => trim((string) ($this->search ?? '')) !== '',
        ];
    }

    private function normalizeSearch(): void
    {
        // Apply the field's limit to restored values and browser updates alike.
        $this->search = $this->chatsSearch && is_string($this->search) ? mb_substr($this->search, 0, 100) : null;
    }

    /** Reload from the top, keeping as many chats as are loaded now. */
    #[On('refresh')]
    #[On('wc-chat-lock-changed')]
    public function refreshLoadedChats(): void
    {
        // The list may already be empty when two events arrive in one request.
        $depth = max($this->reloadDepth, count($this->conversationIds));
        $start = $this->windowStart;
        $this->hardRefresh();
        $this->reloadDepth = $depth;
        $this->windowStart = $start;

        // The open chat marks a send, receive, edit or delete: the island has all that changed.
        if ($this->isRowsRefresh()) {
            $this->refreshResults('__dispatch');
        }
    }

    /** Any other sender of `refresh`, and a bundled request, renders the whole list. */
    private function isRowsRefresh(): bool
    {
        $calls = $this->wirechatRequestEntry()['calls'] ?? [];

        return count($calls) === 1 && ($calls[0]['method'] ?? null) === '__dispatch'
            && ($calls[0]['params'] ?? null) === ['refresh', ['rows' => true]];
    }

    #[On('hardRefresh')]
    public function hardRefresh(): void
    {
        unset($this->conversations);
        $this->windowResolved = false;
        $this->removingRows = false;
        $this->reloadDepth = 0;
        $this->conversationIds = [];
        $this->cursorUpdatedAt = null;
        $this->cursorCreatedAt = null;
        $this->cursorId = null;
        $this->cursorRank = 0;
        $this->windowStart = null;
        $this->canLoadMore = false;
        $this->waitingAt = null;
        $this->waiting = false;
    }

    #[On('refresh-chats')]
    public function refreshChats(): void
    {
        if ($this->isRepeatedNotification()) {
            $this->refreshForNotification();

            return;
        }

        $this->refreshLoadedChats();
    }

    #[On('chat-deleted')]
    public function chatDeleted($conversationId): void
    {
        if (! is_int($conversationId) && ! is_string($conversationId)) {
            return;
        }

        unset($this->conversations);
        $this->removingRows = true;
        $this->conversationIds = array_values(array_filter(
            $this->conversationIds,
            fn ($id) => (string) $id !== (string) $conversationId
        ));

        // Keep the last match dismissed. If another page exists, let the
        // exhausted window refill in the host's current order.
        if ($this->conversationIds === []) {
            $this->windowResolved = ! $this->canLoadMore;
        }
    }

    #[On('chat-exited')]
    public function chatExited($conversationId): void
    {
        $this->chatDeleted($conversationId);
    }

    /**
     * Real-time notify: reload so latest conversation can jump to top.
     * Skip for message requests — those are handled by the Requests component.
     */
    public function refreshComponent($event): void
    {
        if (! empty($event['is_request'])) {
            return;
        }

        if ($this->isRepeatedNotification()) {
            $this->refreshForNotification();

            return;
        }

        $this->refreshLoadedChats();
        // Only ordinary participant notifications carry this explicit flag.
        // Request decisions and general refresh events still update the whole list.
        if (($event['is_request'] ?? null) === false) {
            $this->refreshResults('refreshComponent', '__dispatch');
        }
    }

    /**
     * With web push, one broadcast reaches this list twice in a request: as its
     * own Echo event and as the `refresh-chats` event of the notification script.
     * True only if the request consists of such calls.
     */
    private function isRepeatedNotification(): bool
    {
        $entry = $this->wirechatRequestEntry();
        $calls = $entry['calls'] ?? [];
        if (static::class !== self::class || count($calls) < 2
            || array_diff(array_keys($entry['updates'] ?? []), ['selectedConversationId']) !== []) {
            return false;
        }

        $listeners = $this->getListeners();
        $broadcasts = 0;
        foreach ($calls as $call) {
            $event = $call['params'][0] ?? null;
            if (($call['method'] ?? null) !== '__dispatch' || isset($call['metadata']['island']) || ! is_string($event)) {
                return false;
            }
            if ($event === 'refresh-chats') {
                continue;
            }
            if (($listeners[$event] ?? null) !== 'refreshComponent' || data_get($call, 'params.1.0.is_request') !== false) {
                return false;
            }
            $broadcasts++;
        }

        return $broadcasts > 0;
    }

    /** Reload and render once, whichever of those calls runs first. */
    private function refreshForNotification(): void
    {
        if ($this->notificationHandled) {
            return;
        }

        $this->notificationHandled = true;
        $this->refreshLoadedChats();
        $this->renderResults();
    }

    protected function initialize(): void
    {
        // A changed panel heading needs the root. Resolve callbacks only once
        // if a tentative results render falls back to the full view.
        if (! $this->headingResolved) {
            $this->headingResolved = true;
            $panelHeading = $this->featureOverrides['panelHeading'] ?? null;
            if ($panelHeading === false) {
                $this->heading = null;
            } elseif ($panelHeading || $this->heading === get_class_vars(static::class)['heading']) {
                $this->heading = $this->panel()?->getHeading();
            }
        }

        $this->createChatAction = ($this->createChatAction ?? $this->panel()?->hasCreateChatAction())
            && Access::createChats($this->auth);

        $this->chatsSearch ??= $this->panel()?->hasChatsSearch();

        $this->redirectToHomeAction ??= $this->widget
            ? false
            : $this->panel()?->hasRedirectToHomeAction();
    }

    protected function applySearchConditions($query): Builder
    {
        $auth = $this->auth;
        $search = new ParticipantSearch($this->panel()->getSearchableAttributes(), (string) $this->search, $this->columnExists(...));

        return $query->withDeleted()->where(function ($query) use ($auth, $search) {
            $query->whereHas('participants', function ($participants) use ($auth, $search) {
                if ($auth instanceof Model) {
                    $participants->withoutParticipantable($auth);
                }

                $participants->whereHas('participantable', $search->apply(...));
            });

            if ($auth instanceof Model) {
                $query->orWhere(function ($self) use ($auth, $search) {
                    $self->selfChats()
                        ->whereHas('participants', function ($participants) use ($auth, $search) {
                            // The account type is known here. Only the peer branch
                            // needs Laravel to discover the possible morph types.
                            $participants->whereParticipantable($auth)
                                ->whereHasMorph('participantable', [$auth::class], $search->apply(...));
                        });
                });
            }

            $query->orWhereHas('group', function ($group) {
                $group->matchingText((string) $this->search);
            });
        });
    }

    protected function columnExists($table, $field, &$columnCache): bool
    {
        $columnCache[$table] ??= Schema::getColumnListing($table);

        return in_array($field, $columnCache[$table], true);
    }

    public function render()
    {
        $this->initialize();

        return view('wirechat::livewire.chats.chats', [
            'conversations' => $this->conversations,
        ]);
    }

    protected function keepsMessageSearch(): bool
    {
        return ChatsHeader::canKeepMessageSearch();
    }

    /** @return array{searchUrl: string, chatUrl: string, isWidget: bool} */
    protected function messageSearchData(): array
    {
        return [
            'searchUrl' => route('wirechat.search.'.$this->panel()->getId(), [], false),
            'chatUrl' => $this->panel()->chatUrl('__chat__', false),
            'isWidget' => $this->isWidget(),
        ];
    }

    protected function liveScopes(): array
    {
        // The last two are the viewer's own doing in another tab or on another device.
        return ['participant' => ['membership', 'join-request', 'details', 'own-message', 'own-hidden']];
    }

    /** The list's own look at what changed follows a reconnect. */
    protected function syncsAfterReconnect(): bool
    {
        return false;
    }

    protected function liveConversationId(): int|string|null
    {
        return null;
    }

    protected function applyLiveState(array $scopes): void
    {
        $this->refreshLoadedChats();
    }
}
