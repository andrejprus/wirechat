<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Services\ContactLists;

/**
 * The chips above the chat list: all chats, or those with the people of one list.
 *
 * @property-read Collection<int, ContactList> $contactLists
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

    /** Null shows all chats: nothing chosen, or a list that is gone. */
    public function activeContactList(): ?ContactList
    {
        return $this->activeList === null ? null
            : $this->contactLists->first(fn (ContactList $list): bool => $list->getKey() === $this->activeList);
    }

    public function showContactList(mixed $list): void
    {
        $this->activeList = is_int($list) && $this->contactLists->contains(fn (ContactList $own): bool => $own->getKey() === $list) ? $list : null;
        $this->hardRefresh();
    }

    #[On('wirechat-lists-changed')]
    public function contactListsChanged(): void
    {
        unset($this->contactLists);
        $this->hardRefresh();
    }
}
