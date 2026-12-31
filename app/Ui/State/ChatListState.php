<?php

namespace Wirechat\Wirechat\Ui\State;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Wirechat\Wirechat\Http\Resources\Ui\ChatRowResource;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ChangeDigest;
use Wirechat\Wirechat\Queries\ChatList;
use Wirechat\Wirechat\Services\ChatListMemory;
use Wirechat\Wirechat\Services\ChatRowMenu;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Ui\Cursor;
use Wirechat\Wirechat\Ui\Presenters\ChangeCheckPresenter;
use Wirechat\Wirechat\Ui\Presenters\ChatListChipsPresenter;
use Wirechat\Wirechat\Ui\Presenters\ChatListHeaderPresenter;
use Wirechat\Wirechat\Ui\Presenters\ChatListPresenter;
use Wirechat\Wirechat\Ui\Presenters\ChatListRowsPresenter;
use Wirechat\Wirechat\Ui\Slot;
use Wirechat\Wirechat\Ui\UiErrors;

/**
 * The reads of the chat list for its Vue screen, with the guards of the Livewire
 * list. Nothing here writes.
 */
class ChatListState
{
    /** Rows added at a time. */
    private const int PAGE = 10;

    /** Rows that one reload may ask for: the browser's number is not taken as it is. */
    private const int MAX_DEPTH = 1000;

    public function __construct(
        private readonly OpenChat $chats,
        private readonly ChatRowMenu $rowMenu,
        private readonly ChatListChipsPresenter $chips,
        private readonly ChatListHeaderPresenter $header,
        private readonly ChatListPresenter $list,
        private readonly ChatListRowsPresenter $rows,
        private readonly ChangeCheckPresenter $changes,
    ) {}

    /**
     * The rows of the list, read one of four ways: from the top (also with another
     * search or list), again as many as the page holds (`depth` and `window`), with
     * more below (`more`) or with those above the window (`newer`). The answer says
     * whether its rows replace those of the page or are added to them.
     *
     * @param  array<array-key, mixed>  $query  the query string, as the browser sent it
     * @return array<string, mixed>
     */
    public function rows(Panel $panel, Model $viewer, array $query): array
    {
        abort_unless(Access::panel($viewer, $panel), 403);
        $input = $this->input($panel, $query);

        $lists = $this->chips->lists($panel, $viewer);
        ['active' => $active, 'archive' => $archive, 'shown' => $shown] = $this->shown($panel, $lists, $input['list']);
        $searching = trim((string) $input['search']) !== '';
        $scope = $this->scope($panel, $input['search'], $shown);

        $chatList = new ChatList($panel, $viewer);
        $conversations = fn (): Builder => $chatList->conversations(
            $searching ? fn (Builder $found): Builder => $chatList->matching($found, (string) $input['search'], ChatList::columnExists(...)) : null,
            $active,
            $active !== null ? $lists : collect(),
            $archive && ! $searching,
        );

        $paging = $input['more'] !== null || $input['newer'] !== null;
        // Read before the rows: what changes meanwhile then shows as a change.
        $digest = $paging ? null : (new ChangeDigest($panel, $viewer))->ofList();
        $read = $this->page($panel, $viewer, $chatList, $conversations, $input, $scope, $searching || $active !== null || $archive);
        ['page' => $page, 'waiting' => $waiting] = $read;

        $hydrated = $chatList->hydrate($page['ids'], $waiting['chats']);
        $presented = $this->rows->present($panel, $viewer, $hydrated, $input['selected']);
        $rows = array_map(ChatRowResource::from(...), $presented['rows']);

        $data = [
            'replace' => $read['replace'],
            'rows' => $rows,
            'unreadIndicator' => $panel->hasUnreadIndicator() ? $presented['unreadIndicatorType']->value : null,
            'more' => $page['more'] ? Cursor::seal('more', $viewer, $scope, [
                'start' => $page['start'], 'after' => $page['after'], 'at' => $waiting['at'], 'loaded' => $read['loaded'],
            ]) : null,
            'window' => Cursor::seal('window', $viewer, $scope, [
                'start' => $page['start'], 'at' => $waiting['at'], 'loaded' => $read['loaded'],
            ]),
            'newer' => $page['start'] !== null,
            'waitingDue' => $waiting['due'],
            'empty' => $rows === [] && $read['replace'] && ! $page['more'] && $page['start'] === null
                ? $this->list->emptyState($searching, $archive, ! $searching && ! $archive && $active !== null)
                : null,
        ];

        if ($paging) {
            return $data;
        }

        // A reload of the rows the page holds: a host's parts are not drawn anew with it.
        if ($input['window'] === null) {
            $data['slots'] = $panel->uiSlotEntries([Slot::ListHeader, Slot::ListNotice, Slot::ListFooter, Slot::WelcomePane], $viewer);
        }

        return $data + [
            'search' => $input['search'],
            'list' => $shown,
            'header' => $this->header($panel, $viewer),
            'chips' => $this->chips($panel, $viewer, $lists, $active, $archive),
            'changes' => [
                'url' => $this->changes->url($panel),
                'digest' => $digest,
                'channels' => $this->changes->channels($panel, $viewer),
            ],
        ];
    }

    /**
     * The first screen's data of the list, for the page that draws its mount point:
     * what `rows()` answers from the top, with the search and list that the session
     * keeps for the full page. A refusal stands in place of the data.
     *
     * @return array{data: array<string, mixed>}|array{refused: array{status: int, code: string, message: string}}
     */
    public function embedded(Panel $panel, Model $viewer, ?string $selected = null): array
    {
        $kept = $this->sessionScope($panel);
        $memory = app(ChatListMemory::class);
        $search = $memory->search($kept);
        $list = $memory->list($kept);

        try {
            return ['data' => $this->rows($panel, $viewer, array_filter([
                'search' => is_string($search) ? $search : null,
                'list' => $list === 'archive' || (is_int($list) && $list >= 0) ? (string) $list : null,
                'selected' => $selected,
            ], static fn (?string $value): bool => $value !== null))];
        } catch (HttpExceptionInterface $e) {
            return ['refused' => UiErrors::refusal($e)];
        }
    }

    /**
     * What the menu of a listed chat offers. A chat with a PIN that was not entered
     * keeps its menu, without the entries that would read or remove it.
     *
     * @return array{actions: list<string>, lists: list<array{id: int, icon: string, name: string, depth: int, in: bool}>}
     */
    public function menu(Panel $panel, Model $viewer, string $id): array
    {
        abort_unless(Access::panel($viewer, $panel), 403);
        $chat = $this->rowMenu->find($viewer, $id);
        abort_if($chat === null, 403);
        $this->chats->mustBeListed($panel, $viewer, $chat);

        $lists = fn () => $this->chips->lists($panel, $viewer);
        $actions = $this->rowMenu->actions($panel, $viewer, $chat, $lists);

        return [
            'actions' => $actions,
            'lists' => in_array('lists', $actions, true) ? $this->rowMenu->lists($viewer, $lists(), $chat) : [],
        ];
    }

    /**
     * Keeps the search, the chosen list and how far the list is read for the next
     * visit of the page, as the Livewire list does. Only what is named is changed,
     * except that another search or list drops the depth of the one before.
     *
     * The depth comes as `window`, as the last read of the rows gave it, beside the
     * `search` and `list` of that read: absent ones are none, as for the read.
     *
     * @param  array<array-key, mixed>  $input  `search`, `list` and `window`, as the browser sent them
     */
    public function keep(Panel $panel, Model $viewer, array $input): void
    {
        abort_unless(Access::panel($viewer, $panel), 403);

        $memory = app(ChatListMemory::class);
        $scope = $this->sessionScope($panel);
        // Opened before anything is written.
        $place = array_key_exists('window', $input) ? $this->place($panel, $viewer, $input) : null;

        if (array_key_exists('search', $input)) {
            abort_unless(is_string($input['search']), 422);
            $search = ChatList::search($input['search'], (bool) $panel->hasChatsSearch());

            if ($search !== null) {
                $memory->keepSearch($scope, $search);
            }
        }

        if (array_key_exists('list', $input)) {
            $memory->keepList($scope, $input['list'] === 'archive'
                ? $memory->chosenArchive($panel)
                : $memory->chosenList($this->chips->lists($panel, $viewer), $input['list']));
        }

        if ($place !== null && $place['loaded'] > 0) {
            $memory->keepDepth($scope, $place['loaded'], $place['start']);
        } elseif (array_key_exists('search', $input) || array_key_exists('list', $input)) {
            $memory->forgetDepth($scope);
        }
    }

    /**
     * What the sealed window of a read says: how many rows the page holds and where
     * they begin. A window of another search or list is a conflict.
     *
     * @param  array<array-key, mixed>  $input
     * @return array{loaded: int, start: array<int, int|string>|null}
     */
    private function place(Panel $panel, Model $viewer, array $input): array
    {
        $window = $input['window'];
        $search = $input['search'] ?? null;
        $list = $input['list'] ?? null;
        abort_unless(is_string($window) && ($search === null || is_string($search))
            && ($list === null || $list === 'archive' || (is_int($list) && $list >= 0)), 422);

        ['shown' => $shown] = $this->shown($panel, $this->chips->lists($panel, $viewer), $list);
        $scope = $this->scope($panel, ChatList::search($search, (bool) $panel->hasChatsSearch()), $shown);
        $place = Cursor::open($window, 'window', $viewer, $scope);

        return ['loaded' => (int) $place['loaded'], 'start' => $place['start']];
    }

    /**
     * The list that is shown for what was asked: one of the viewer's, the archive or all chats.
     *
     * @param  Collection<int, ContactList>  $lists  the viewer's own
     * @return array{active: ?ContactList, archive: bool, shown: int|string}
     */
    private function shown(Panel $panel, Collection $lists, int|string|null $list): array
    {
        $active = $this->chips->active($lists, $list);
        $archive = $this->chips->showsArchive($panel, $list);

        return ['active' => $active, 'archive' => $archive, 'shown' => $archive ? 'archive' : ($active?->getKey() ?? 0)];
    }

    /** What the places of a read are good for: this panel, search and shown list. */
    private function scope(Panel $panel, ?string $search, int|string $shown): string
    {
        return hash('sha256', serialize([$panel->getId(), trim((string) $search) !== '' ? $search : null, $shown]));
    }

    /** Under which the full page keeps its list in the session. */
    private function sessionScope(Panel $panel): string
    {
        $guard = $panel->authenticatedGuard();

        return ChatList::sessionScope($panel->getId(), $guard, $guard === null ? null : auth($guard)->user(), widget: false);
    }

    /**
     * @param  array<array-key, mixed>  $query
     * @return array{search: ?string, list: int|string|null, selected: ?string, depth: int, more: ?string, newer: ?string, window: ?string}
     */
    private function input(Panel $panel, array $query): array
    {
        $text = static function (string $key) use ($query): ?string {
            $value = $query[$key] ?? null;
            abort_unless($value === null || is_string($value), 422);

            return $value;
        };
        $list = $text('list');
        abort_unless($list === null || $list === 'archive' || preg_match('/\A\d{1,18}\z/', $list) === 1, 422);
        $depth = $text('depth');
        abort_unless($depth === null || preg_match('/\A\d{1,9}\z/', $depth) === 1, 422);
        $selected = $text('selected');
        abort_unless($selected === null || strlen($selected) <= 64, 422);

        return [
            'search' => ChatList::search($text('search'), (bool) $panel->hasChatsSearch()),
            'list' => $list === null || $list === 'archive' ? $list : (int) $list,
            'selected' => $selected,
            'depth' => min(max((int) $depth, self::PAGE), self::MAX_DEPTH),
            'more' => $text('more'),
            'newer' => $text('newer'),
            'window' => $text('window'),
        ];
    }

    /**
     * The ids to show, as the Livewire list reads them for loadMore, loadNewer and a refresh.
     *
     * @param  Closure(): Builder  $conversations
     * @param  array{search: ?string, list: int|string|null, selected: ?string, depth: int, more: ?string, newer: ?string, window: ?string}  $input
     * @param  bool  $filtered  whether a search, a list or the archive narrows the chats
     * @return array{page: array{ids: list<int|string>, more: bool, start: array<int, int|string>|null, after: array<int, int|string>|null}, waiting: array{chats: array<int|string, int>|null, at: int|null, due: int|null}, replace: bool, loaded: int}
     */
    private function page(Panel $panel, Model $viewer, ChatList $list, Closure $conversations, array $input, string $scope, bool $filtered): array
    {
        $modified = $panel->hasConversationsQueryModifier();
        $windowed = ! $modified;
        $start = null;
        $at = null;
        $depth = $input['depth'];

        if ($input['newer'] !== null) {
            $place = Cursor::open($input['newer'], 'window', $viewer, $scope);
            $at = $place['at'];
            $depth = min(ChatList::WINDOW, $place['loaded'] + self::PAGE);
            $start = $place['start'] === null ? null : $list->newerStart($conversations(), $list->waiting($at)['chats'], $place['start']);
        } elseif ($input['more'] !== null) {
            $place = Cursor::open($input['more'], 'more', $viewer, $scope);
            $at = $place['at'];
            $depth = min(self::MAX_DEPTH, $place['loaded'] + self::PAGE);
            $start = $place['start'];

            // A short list in its own order only needs what follows the last row.
            if ($start === null && ! ($depth > ChatList::WINDOW && $windowed) && ! $filtered && ! $modified
                && empty($conversations()->getQuery()->orders)) {
                $waiting = $list->waiting($at);
                $page = $list->page($conversations, $waiting['chats'], self::PAGE, null, $place['after'], [], $windowed);

                return ['page' => $page, 'waiting' => $waiting, 'replace' => false, 'loaded' => $place['loaded'] + count($page['ids'])];
            }
        } elseif ($input['window'] !== null) {
            $start = Cursor::open($input['window'], 'window', $viewer, $scope)['start'];
        }

        $waiting = $list->waiting($at);
        $page = $list->page($conversations, $waiting['chats'], $depth, $start, null, [], $windowed);

        return ['page' => $page, 'waiting' => $waiting, 'replace' => true, 'loaded' => count($page['ids'])];
    }

    /** @return array<string, mixed> */
    private function header(Panel $panel, Model $viewer): array
    {
        $values = $this->header->values($panel, $viewer, fn (): int => $this->header->incomingRequests($viewer));
        $newChat = $this->header->offersNewChat($panel, $viewer);
        $home = $this->header->offersHome($panel, false) && filled($values['homeUrl']);

        return [
            'heading' => $panel->getHeading(),
            'search' => (bool) $panel->hasChatsSearch(),
            'messageSearch' => $panel->hasMessageSearch() ? $this->list->messageSearch($panel, false) : null,
            'newChat' => $newChat,
            'homeUrl' => $home ? $values['homeUrl'] : null,
            'settings' => $values['hasSettings'],
            'requests' => $values['hasMessageRequests'],
            'pendingRequests' => $values['pendingMessageRequestsCount'],
            'createGroups' => $values['canCreateGroups'],
            'contactLists' => $values['hasContactLists'],
            'menu' => $values['hasHeaderMenuActions'],
            'singleAction' => $values['hasSingleHeaderMenuAction'],
            // A panel's own markup is not sent: a screen draws no markup from data.
            'icons' => array_map(
                static fn (array $icon): ?string => is_string($icon['icon']) ? $icon['icon'] : null,
                $this->header->actionIcons($panel, $home, $newChat),
            ),
        ];
    }

    /**
     * @param  Collection<int, ContactList>  $lists
     * @return array{all: bool, lists: list<array<string, mixed>>, archive: ?array{pressed: bool}}|null null where there is nothing to choose between
     */
    private function chips(Panel $panel, Model $viewer, Collection $lists, ?ContactList $active, bool $archive): ?array
    {
        $hasArchived = null;
        $archived = function () use (&$hasArchived, $panel, $viewer): bool {
            return $hasArchived ??= $this->chips->hasArchived($panel, $viewer);
        };

        if (! $this->chips->offered($lists, $archived, $archive)) {
            return null;
        }

        return [
            'all' => $active === null && ! $archive,
            'lists' => array_map(static fn (array $chip): array => [
                'id' => $chip['list']->getKey(),
                'name' => $chip['list']->name,
                'icon' => $chip['list']->icon,
                'colour' => $chip['list']->colour,
                'nested' => $chip['list']->parent_id !== null,
                'pressed' => $chip['onPath'],
            ], $this->chips->chips($lists, $active)),
            'archive' => $archived() || $archive ? ['pressed' => $archive] : null,
        ];
    }
}
