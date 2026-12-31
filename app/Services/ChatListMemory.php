<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Support\Collection;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Panel;

/**
 * What the chat list keeps in the session, so that it outlives the page: the
 * search, the chosen list and how many rows it held. Both screens of the list go
 * by these keys, under the scope of ChatList::sessionScope, which gives the
 * widget its own.
 *
 * The Livewire list stores the search and the list through `#[Session]`
 * properties, which put text and numbers into the session as they are.
 */
class ChatListMemory
{
    public const string SEARCH_KEY = 'wirechat_chats_search:';

    public const string LIST_KEY = 'wirechat_chats_list:';

    private const string DEPTH_KEY = 'wirechat_chats_depth:';

    public function search(string $scope): mixed
    {
        return session(self::SEARCH_KEY.$scope);
    }

    /** The chosen list: its id, 0 for all chats, 'archive', or null where nothing was chosen. */
    public function list(string $scope): mixed
    {
        return session(self::LIST_KEY.$scope);
    }

    /**
     * @param  Collection<int, ContactList>  $lists  the viewer's own
     * @param  mixed  $list  the id the browser sent
     * @return int One of the viewer's own lists, else 0 for all chats.
     */
    public function chosenList(Collection $lists, mixed $list): int
    {
        return is_int($list) && $lists->contains(fn (ContactList $own): bool => $own->getKey() === $list) ? $list : 0;
    }

    /** The archive, chosen as a list is, where the panel has one. */
    public function chosenArchive(?Panel $panel): string
    {
        abort_unless($panel?->hasChatArchive(), 404);

        return 'archive';
    }

    /** For a screen without `#[Session]` properties: the text as it is, under the same key. */
    public function keepSearch(string $scope, string $search): void
    {
        session()->put(self::SEARCH_KEY.$scope, $search);
    }

    /** @param  int|string  $list  as chosenList() or chosenArchive() gave it */
    public function keepList(string $scope, int|string $list): void
    {
        session()->put(self::LIST_KEY.$scope, $list);
    }

    /** @return mixed `depth` and `start` as keepDepth() stored them */
    public function depth(string $scope): mixed
    {
        return session(self::DEPTH_KEY.$scope);
    }

    /**
     * @param  int  $depth  the number of rows the page holds
     * @param  array<int, int|string>|null  $start  the place of the first of them, when not the top
     */
    public function keepDepth(string $scope, int $depth, ?array $start): void
    {
        session()->put(self::DEPTH_KEY.$scope, ['depth' => $depth, 'start' => $start]);
    }

    /** For a screen that changed what its list shows and does not yet know how far it is read. */
    public function forgetDepth(string $scope): void
    {
        session()->forget(self::DEPTH_KEY.$scope);
    }
}
