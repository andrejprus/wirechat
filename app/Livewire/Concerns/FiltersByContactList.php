<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Services\ChatArchive;
use Wirechat\Wirechat\Services\ContactLists;

/**
 * The chips above the chat list: all chats, those with the people of one list, or the archive.
 *
 * @property-read Collection<int, ContactList> $contactLists
 * @property-read bool $hasArchivedChats
 */
trait FiltersByContactList
{
    /** Kept in the session, as the search is. Looked up among the owner's lists on every request. */
    #[Locked]
    #[Session(key: 'wirechat_chats_list:{searchSessionScope}')]
    public $activeList;

    /** @return Collection<int, ContactList> */
    #[Computed]
    public function contactLists(): Collection
    {
        $owner = auth()->user();

        return $owner instanceof Model && $this->panel()?->hasContactLists() ? app(ContactLists::class)->of($owner) : collect();
    }

    /** The list the chats are filtered by. Nothing chosen yet means the default list; 0 means all chats. */
    public function activeContactList(): ?ContactList
    {
        if ($this->activeList === null) {
            return $this->contactLists->first(fn (ContactList $list): bool => $list->is_default);
        }

        return $this->contactLists->first(fn (ContactList $list): bool => $list->getKey() === $this->activeList);
    }

    /**
     * The outer lists; then, under the one filtered by, the way down to it and
     * what lies inside it. A hidden chip still shows while it is on that way.
     *
     * @return list<array{list: ContactList, onPath: bool}>
     */
    public function contactListChips(): array
    {
        $lists = app(ContactLists::class);
        $active = $this->activeContactList();
        $path = $active === null ? [] : array_map(fn (ContactList $list): int => $list->getKey(), $lists->path($this->contactLists, $active));
        $chips = [];

        foreach ($lists->tree($this->contactLists) as ['list' => $list]) {
            $onPath = in_array($list->getKey(), $path, true);
            $offered = $list->parent_id === null || in_array($list->parent_id, $path, true);

            if ($onPath || ($offered && $list->shows_chip)) {
                $chips[] = ['list' => $list, 'onPath' => $onPath];
            }
        }

        return $chips;
    }

    public function showContactList(mixed $list): void
    {
        $this->activeList = is_int($list) && $this->contactLists->contains(fn (ContactList $own): bool => $own->getKey() === $list) ? $list : 0;
        $this->hardRefresh();
    }

    public function showingArchive(): bool
    {
        return $this->activeList === 'archive' && $this->panel()?->hasChatArchive();
    }

    public function showArchive(): void
    {
        abort_unless($this->panel()?->hasChatArchive(), 404);
        $this->activeList = 'archive';
        $this->hardRefresh();
    }

    /** Whether the viewer has anything archived, for its chip. */
    #[Computed]
    public function hasArchivedChats(): bool
    {
        $owner = auth()->user();

        return $owner instanceof Model && $this->panel()?->hasChatArchive() && app(ChatArchive::class)->hasAny($owner, $this->panel());
    }

    #[On('wirechat-lists-changed')]
    public function contactListsChanged(): void
    {
        unset($this->contactLists, $this->hasArchivedChats);
        $this->hardRefresh();
    }
}
