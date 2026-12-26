<?php

namespace Wirechat\Wirechat\Livewire\Chats;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\Component;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithUI;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Enums\UnreadIndicatorType;
use Wirechat\Wirechat\Support\Like;

/**
 * @property-read Authenticatable|null $auth
 * @property-read Collection<int, Conversation> $conversations
 * @property int|string|null $selectedConversationId
 * @property array<int, int|string> $conversationIds
 */
class Chats extends Component
{
    use HasPanel, InteractsWithUI, Widget;
    use ReceivesLiveUpdates;

    /** Kept in the session: on the full page, opening a chat mounts this list again. */
    #[Session(key: 'wirechat_chats_search:{searchSessionScope}')]
    public $search;

    /**
     * Store ONLY ids (no models) to avoid ModelSynth refetching.
     *
     * @var array<int,int|string>
     */
    #[Locked]
    public array $conversationIds = [];

    public bool $canLoadMore = false;

    public $selectedConversationId;

    public ?string $pendingInviteToken = null;

    public ?string $pendingInvitePanel = null;

    /** @var int|string|null */
    public $pendingConversationId = null;

    public ?string $pendingConversationPanel = null;

    // Cursor state for stable "Load more"
    // Cursor state for stable "Load more" (3-tuple: updated_at, created_at, id)
    public ?string $cursorUpdatedAt = null;

    public ?string $cursorCreatedAt = null;

    /** @var int|string|null */
    public $cursorId = null;

    #[Locked]
    public ?bool $createChatAction = null;

    #[Locked]
    public ?bool $chatsSearch = null;

    #[Locked]
    public ?bool $redirectToHomeAction = null;

    #[Locked]
    public ?string $heading = '';

    /** How many chats the next reload from the top fetches, so a refresh keeps those loaded. */
    protected int $reloadDepth = 0;

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);

        // A restored search must not filter a list that has no search field to clear it.
        if (! ($this->chatsSearch ?? Wirechat::getPanel($this->resolvePanelId())?->hasChatsSearch())) {
            $this->search = null;
        }

        $this->selectedConversationId = request()->conversation;
        $this->pendingInviteToken = session()->pull('wirechat_pending_invite_token');
        $this->pendingInvitePanel = session()->pull('wirechat_pending_invite_panel');
        $this->pendingConversationId = session()->pull('wirechat_pending_conversation_id');
        $this->pendingConversationPanel = session()->pull('wirechat_pending_conversation_panel');
        $this->conversationIds = [];
        $this->cursorUpdatedAt = null;
        $this->cursorCreatedAt = null;
        $this->cursorId = null;
        $this->canLoadMore = false;
    }

    /**
     * Each panel, account and layout has its own remembered search. The panel
     * property is still empty when the session is read on the default panel.
     */
    #[Computed(cache: false)]
    public function searchSessionScope(): string
    {
        $user = auth()->user();

        return implode(':', [
            $this->resolvePanelId(),
            MorphClassResolver::encode($user?->getMorphClass() ?? 'guest'),
            $user?->getAuthIdentifier(),
            $this->widget ? 'widget' : 'page',
        ]);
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
        $encodedType = MorphClassResolver::encode($user?->getMorphClass());
        $userId = $user?->getKey();

        $listeners = [];

        if ($this->panel() === null) {
            \Log::warning('Wirechat: No panels registered in Chat Component');

            return $listeners;
        }

        $panelId = $this->panel()->getId();
        $channelName = "$panelId.participant.$encodedType.$userId";
        $listeners["echo-private:{$channelName},.Wirechat\\Wirechat\\Events\\NotifyParticipant"] = 'refreshComponent';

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

    public function pendingMessageRequestsCount(): int
    {
        $user = $this->auth;

        if (! $user || ! $this->panel()->hasMessageRequests()) {
            return 0;
        }

        return Wirechat::messageRequestModelClass()::query()
            ->pending()
            ->whereHas('conversation')
            ->where(function ($query) use ($user) {
                $query->where(function ($recipientQuery) use ($user) {
                    $recipientQuery->whereRecipient($user);
                })->orWhere(function ($senderQuery) use ($user) {
                    $senderQuery->whereSender($user);
                });
            })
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
        if (empty($this->conversationIds)) {
            $this->loadConversationIds(); // initial load only
        }

        if (empty($this->conversationIds)) {
            return collect();
        }

        $user = $this->auth;
        $ids = $this->conversationIds;
        $positions = array_flip($ids);
        $table = Wirechat::conversationModelTable();

        // Checked on every render: the user may have left a conversation since it was listed.
        $conversationQuery = Wirechat::conversationModelClass()::query()
            ->whereIn($table.'.id', $ids)
            ->whereHasParticipant($user->getKey(), $user->getMorphClass());

        if ($this->panel()->hasUnreadIndicator()) {
            if ($this->panel()->getUnreadIndicatorType() === UnreadIndicatorType::Count) {
                $conversationQuery->withUnreadCountFor($user);
            } else {
                $conversationQuery->withUnreadExistsFor($user);
            }
        }

        $conversations = $conversationQuery
            ->withLastMessageId()
            ->with([
                'group.cover' => fn ($q) => $q->select('id', 'url', 'attachable_type', 'attachable_id', 'file_path', 'mime_type'),
            ])
            ->get()
            // Preserve the exact order of loaded ids (prevents swapping)
            ->sortBy(fn (Conversation $c) => $positions[$c->id] ?? PHP_INT_MAX)
            ->values();

        Wirechat::conversationModelClass()::loadLastMessages($conversations);

        // The list shows the peer of a private chat but no members of a group, so
        // groups leave the relation unloaded instead of holding all their members.
        $conversations->reject(fn (Conversation $conversation) => $conversation->isGroup())->load([
            'participants' => fn ($q) => $q->select(
                'id',
                'participantable_id',
                'participantable_type',
                'conversation_id',
                'conversation_read_at'
            )->with(['participantable', 'actions']),
        ]);

        // Set peer/auth participants without extra queries (participants already loaded)
        $conversations->each(function (Conversation $conversation) use ($user) {
            if ($conversation->isPrivate() || $conversation->isSelf()) {
                $conversation->auth_participant = $conversation->participant($user);
                $conversation->peer_participant = $conversation->peerParticipant($user);
            }
        });

        return $conversations;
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

        $baseQuery = Wirechat::conversationModel()->newQuery();
        $baseQuery->whereHasParticipant($auth->getKey(), $auth->getMorphClass());
        $baseQuery->where(function ($query) {
            $query->where('type', ConversationType::GROUP)
                ->orWhere('type', ConversationType::SELF)
                ->orWhere(function ($privateQuery) {
                    $privateQuery->where('type', ConversationType::PRIVATE)
                        ->has('participants', '=', 2);
                });
        });

        if (trim($this->search ?? '') !== '') {
            $baseQuery = $this->applySearchConditions($baseQuery);
        } else {
            $baseQuery->withoutDeleted()->withoutBlanks();
        }

        $baseQuery = $this->panel()->applyConversationsQueryModifier($baseQuery, $auth);

        // deterministic ordering for cursor paging (3-tuple: updated_at, created_at, id)
        $baseQuery
            ->orderByDesc($table.'.updated_at')
            ->orderByDesc($table.'.created_at')
            ->orderByDesc($table.'.id');

        // If we already have a cursor, load older than it (3-tuple comparison)
        if ($this->cursorUpdatedAt !== null && $this->cursorCreatedAt !== null && $this->cursorId !== null) {
            $baseQuery->where(function ($q) use ($table) {
                $q->where($table.'.updated_at', '<', $this->cursorUpdatedAt)
                    ->orWhere(function ($q2) use ($table) {
                        $q2->where($table.'.updated_at', '=', $this->cursorUpdatedAt)
                            ->where($table.'.created_at', '<', $this->cursorCreatedAt);
                    })
                    ->orWhere(function ($q3) use ($table) {
                        $q3->where($table.'.updated_at', '=', $this->cursorUpdatedAt)
                            ->where($table.'.created_at', '=', $this->cursorCreatedAt)
                            ->where($table.'.id', '<', $this->cursorId);
                    });
            });
        }

        // Select id + updated_at + created_at so we can advance the cursor without another query
        /** @var \Illuminate\Database\Eloquent\Collection<int, Conversation> $rows */
        $rows = $baseQuery
            ->select([$table.'.id', $table.'.updated_at', $table.'.created_at'])
            ->take($perPage + 1)
            ->get();

        $this->canLoadMore = $rows->count() > $perPage;

        $rows = $rows->take($perPage);

        $newIds = $rows->pluck('id')->all();

        // Append only; stable
        $this->conversationIds = array_values(array_unique([
            ...$this->conversationIds,
            ...$newIds,
        ]));

        // Update cursor
        /** @var Conversation|null $last */
        $last = $rows->last();
        if ($last) {
            $this->cursorUpdatedAt = (string) $last->updated_at;
            $this->cursorCreatedAt = (string) $last->created_at;
            $this->cursorId = $last->id;
        }
    }

    public function loadMore(): void
    {
        if (! $this->canLoadMore) {
            return;
        }

        $this->loadConversationIds();
    }

    public function updatedSearch($value): void
    {
        // The field's maxlength is only a browser hint, and this value is stored in the session.
        $this->search = is_string($this->search) ? mb_substr($this->search, 0, 100) : null;

        // Other results: start again from the first page.
        $this->reloadDepth = 0;
        $this->hardRefresh();
    }

    /** Reload from the top, keeping as many chats as are loaded now. */
    #[On('refresh')]
    public function refreshLoadedChats(): void
    {
        // The list may already be empty when two events arrive in one request.
        $this->reloadDepth = max($this->reloadDepth, count($this->conversationIds));
        $this->hardRefresh();
    }

    #[On('hardRefresh')]
    public function hardRefresh(): void
    {
        $this->conversationIds = [];
        $this->cursorUpdatedAt = null;
        $this->cursorCreatedAt = null;
        $this->cursorId = null;
        $this->canLoadMore = false;
    }

    #[On('refresh-chats')]
    public function refreshChats(): void
    {
        $this->refreshLoadedChats();
    }

    #[On('chat-deleted')]
    public function chatDeleted($conversationId): void
    {
        $this->conversationIds = array_values(array_filter(
            $this->conversationIds,
            fn ($id) => (string) $id !== (string) $conversationId
        ));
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

        $this->refreshLoadedChats();
    }

    protected function initialize(): void
    {
        $defaults = get_class_vars(static::class);

        if ($this->heading === $defaults['heading']) {
            $this->heading = $this->panel()?->getHeading();
        }

        $this->createChatAction ??= $this->panel()?->hasCreateChatAction();

        $this->chatsSearch ??= $this->panel()?->hasChatsSearch();

        $this->redirectToHomeAction ??= $this->widget
            ? false
            : $this->panel()?->hasRedirectToHomeAction();
    }

    protected function applySearchConditions($query): Builder
    {
        $auth = $this->auth;
        $searchableFields = $this->panel()->getSearchableAttributes();
        $groupSearchableFields = ['name', 'description'];
        $columnCache = [];

        return $query->withDeleted()->where(function ($query) use ($auth, $searchableFields, $groupSearchableFields, &$columnCache) {
            $query->whereHas('participants', function ($subquery) use ($auth, $searchableFields, &$columnCache) {
                if ($auth instanceof Model) {
                    $subquery->withoutParticipantable($auth);
                }

                $subquery->whereHas('participantable', function ($query2) use ($searchableFields, &$columnCache) {
                    $query2->where(function ($query3) use ($searchableFields, &$columnCache) {
                        $table = $query3->getModel()->getTable();
                        foreach ($searchableFields as $field) {
                            if ($this->columnExists($table, $field, $columnCache)) {
                                Like::orWhereContains($query3, $field, (string) $this->search);
                            }
                        }
                    });
                });
            });

            if ($auth instanceof Model) {
                $query->orWhere(function ($selfQuery) use ($auth, $searchableFields, &$columnCache) {
                    $selfQuery->where('type', ConversationType::SELF)
                        ->whereHas('participants', function ($subquery) use ($auth, $searchableFields, &$columnCache) {
                            $subquery->where('participantable_type', $auth->getMorphClass())
                                ->where('participantable_id', $auth->getKey())
                                ->whereHas('participantable', function ($query2) use ($searchableFields, &$columnCache) {
                                    $query2->where(function ($query3) use ($searchableFields, &$columnCache) {
                                        $table = $query3->getModel()->getTable();
                                        foreach ($searchableFields as $field) {
                                            if ($this->columnExists($table, $field, $columnCache)) {
                                                Like::orWhereContains($query3, $field, (string) $this->search);
                                            }
                                        }
                                    });
                                });
                        });
                });
            }

            return $query->orWhereHas('group', function ($groupQuery) use ($groupSearchableFields) {
                $groupQuery->where(function ($q) use ($groupSearchableFields) {
                    foreach ($groupSearchableFields as $field) {
                        Like::orWhereContains($q, $field, (string) $this->search);
                    }
                });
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

    protected function liveScopes(): array
    {
        return ['participant' => ['membership', 'join-request', 'details']];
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
