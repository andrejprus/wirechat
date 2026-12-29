<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatArchive;
use Wirechat\Wirechat\Services\ContactLists;

/**
 * The chips above the chat list: all chats, those with the people of one list, or
 * the archive. What is chosen is the value the list keeps in the session: null is
 * the default list, 0 all chats, 'archive' the archived ones, else a list's id.
 */
class ChatListChipsPresenter
{
    /** @return Collection<int, ContactList> the viewer's own lists, where the panel has them */
    public function lists(?Panel $panel, Model|Authenticatable|null $viewer): Collection
    {
        return $viewer instanceof Model && $panel?->hasContactLists() ? app(ContactLists::class)->of($viewer) : collect();
    }

    /** Whether the viewer has anything archived, for its chip. */
    public function hasArchived(?Panel $panel, Model|Authenticatable|null $viewer): bool
    {
        return $viewer instanceof Model && $panel?->hasChatArchive() && app(ChatArchive::class)->hasAny($viewer, $panel);
    }

    /**
     * The list the chats are filtered by, looked up among the viewer's own.
     *
     * @param  Collection<int, ContactList>  $lists
     */
    public function active(Collection $lists, mixed $chosen): ?ContactList
    {
        if ($chosen === null) {
            return $lists->first(fn (ContactList $list): bool => $list->is_default);
        }

        return $lists->first(fn (ContactList $list): bool => $list->getKey() === $chosen);
    }

    public function showsArchive(?Panel $panel, mixed $chosen): bool
    {
        return $chosen === 'archive' && $panel?->hasChatArchive();
    }

    /**
     * Whether there is anything to choose between.
     *
     * @param  Collection<int, ContactList>  $lists
     * @param  Closure(): bool  $hasArchived  asked only without lists
     */
    public function offered(Collection $lists, Closure $hasArchived, bool $showingArchive): bool
    {
        return $lists->isNotEmpty() || $hasArchived() || $showingArchive;
    }

    /**
     * The outer lists; then, under the one filtered by, the way down to it and
     * what lies inside it. A hidden chip still shows while it is on that way.
     *
     * @param  Collection<int, ContactList>  $lists
     * @return list<array{list: ContactList, onPath: bool}>
     */
    public function chips(Collection $lists, ?ContactList $active): array
    {
        $service = app(ContactLists::class);
        $path = $active === null ? [] : array_map(fn (ContactList $list): int => $list->getKey(), $service->path($lists, $active));
        $chips = [];

        foreach ($service->tree($lists) as ['list' => $list]) {
            $onPath = in_array($list->getKey(), $path, true);
            $offered = $list->parent_id === null || in_array($list->parent_id, $path, true);

            if ($onPath || ($offered && $list->shows_chip)) {
                $chips[] = ['list' => $list, 'onPath' => $onPath];
            }
        }

        return $chips;
    }
}
