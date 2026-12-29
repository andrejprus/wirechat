<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Ui\Presenters\ChatListChipsPresenter;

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
        return app(ChatListChipsPresenter::class)->lists($this->panel(), auth()->user());
    }

    /** The list the chats are filtered by. Nothing chosen yet means the default list; 0 means all chats. */
    public function activeContactList(): ?ContactList
    {
        return app(ChatListChipsPresenter::class)->active($this->contactLists, $this->activeList);
    }

    /** @return list<array{list: ContactList, onPath: bool}> */
    public function contactListChips(): array
    {
        return app(ChatListChipsPresenter::class)->chips($this->contactLists, $this->activeContactList());
    }

    protected function offersListChips(): bool
    {
        return app(ChatListChipsPresenter::class)->offered($this->contactLists, fn (): bool => $this->hasArchivedChats, $this->showingArchive());
    }

    public function showContactList(mixed $list): void
    {
        $this->activeList = is_int($list) && $this->contactLists->contains(fn (ContactList $own): bool => $own->getKey() === $list) ? $list : 0;
        $this->hardRefresh();
    }

    public function showingArchive(): bool
    {
        return app(ChatListChipsPresenter::class)->showsArchive($this->panel(), $this->activeList);
    }

    public function showArchive(): void
    {
        abort_unless($this->panel()?->hasChatArchive(), 404);
        $this->activeList = 'archive';
        $this->hardRefresh();
    }

    #[Computed]
    public function hasArchivedChats(): bool
    {
        return app(ChatListChipsPresenter::class)->hasArchived($this->panel(), auth()->user());
    }

    #[On('wirechat-lists-changed')]
    public function contactListsChanged(): void
    {
        unset($this->contactLists, $this->hasArchivedChats);
        $this->hardRefresh();
    }
}
