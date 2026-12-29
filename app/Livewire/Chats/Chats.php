<?php

namespace Wirechat\Wirechat\Livewire\Chats;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\Component;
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
use Wirechat\Wirechat\Queries\ChatList;
use Wirechat\Wirechat\Queries\RecordingPreviews;
use Wirechat\Wirechat\Support\ParticipantChannel;
use Wirechat\Wirechat\Ui\Presenters\ChatListHeaderPresenter;
use Wirechat\Wirechat\Ui\Presenters\ChatListPresenter;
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

    #[Computed]
    protected function showsListHeader(): bool
    {
        return app(ChatListHeaderPresenter::class)->shows(
            $this->panel(), (bool) $this->createChatAction, (bool) $this->chatsSearch, (bool) $this->redirectToHomeAction, $this->heading,
        );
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
        return $this->chatList()->hydrate($ids, $this->waitingChats());
    }

    private function chatList(): ChatList
    {
        $viewer = $this->auth;
        abort_if(! $viewer instanceof Model, 401);

        return new ChatList($this->panel(), $viewer);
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

        if (! $this->auth instanceof Model) {
            $this->waitingDue = null;

            return $this->waiting = null;
        }

        $waiting = $this->chatList()->waiting($this->waitingAt);
        $this->waitingAt = $waiting['at'];
        $this->waitingDue = $waiting['due'];

        return $this->waiting = $waiting['chats'];
    }

    /**
     * Cursor-based IDs paging:
     * Appends older conversations; does not reshuffle existing items.
     */
    protected function loadConversationIds(): void
    {
        $auth = auth()->user();
        abort_if(! $auth instanceof Model, 401);

        $perPage = max(10, $this->reloadDepth);
        $this->reloadDepth = 0;

        $page = $this->chatList()->page(
            fn (): Builder => $this->conversationsQuery(),
            $this->waitingChats(),
            $perPage,
            $this->windowStart,
            $this->cursorUpdatedAt !== null && $this->cursorCreatedAt !== null && $this->cursorId !== null
                ? [$this->cursorUpdatedAt, $this->cursorCreatedAt, $this->cursorId, $this->cursorRank]
                : null,
            $this->conversationIds,
            $this->windowed(),
        );

        $this->windowStart = $page['start'];
        $this->canLoadMore = $page['more'];

        // Append only; stable
        $this->conversationIds = array_values(array_unique([
            ...$this->conversationIds,
            ...$page['ids'],
        ]));

        if ($page['after'] === null) {
            $this->cursorUpdatedAt = $this->cursorCreatedAt = $this->cursorId = null;

            return;
        }

        [$this->cursorUpdatedAt, $this->cursorCreatedAt, $this->cursorId] = $page['after'];
        $this->cursorRank = $page['after'][3] ?? 0;
    }

    /** The listed chats: membership, type and search or deleted/blank conditions. */
    private function conversationsQuery(): Builder
    {
        $list = $this->activeContactList();

        return $this->chatList()->conversations(
            $this->hasSearchTerm() ? fn (Builder $query): Builder => $this->applySearchConditions($query) : null,
            $list,
            $list !== null ? $this->contactLists : collect(),
            $this->panel()->hasChatArchive() && ! $this->hasSearchTerm() && $this->showingArchive(),
        );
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
        if ($this->windowStart !== null || ($nextDepth > ChatList::WINDOW && $this->windowed())) {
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

        $start = $this->chatList()->newerStart($this->conversationsQuery(), $this->waitingChats(), $this->windowStart);
        $this->reloadFrom($start, min(ChatList::WINDOW, count($this->conversationIds) + 10));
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

        $header = app(ChatListHeaderPresenter::class);
        $this->createChatAction = $header->offersNewChat($this->panel(), $this->auth, $this->createChatAction);

        $this->chatsSearch ??= $this->panel()?->hasChatsSearch();

        $this->redirectToHomeAction ??= $header->offersHome($this->panel(), $this->widget);
    }

    protected function applySearchConditions($query): Builder
    {
        return $this->chatList()->matching($query, (string) $this->search, $this->columnExists(...));
    }

    protected function columnExists($table, $field, &$columnCache): bool
    {
        return ChatList::columnExists($table, $field, $columnCache);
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
        return app(ChatListPresenter::class)->messageSearch($this->panel(), $this->isWidget());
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
