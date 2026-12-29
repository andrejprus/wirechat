<?php

namespace Wirechat\Wirechat\Livewire\Chats;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\OffersEmojiCatalog;
use Wirechat\Wirechat\Livewire\Concerns\OpensAsSettingsWindow;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesOwner;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Models\ContactListMember;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ContactLists;
use Wirechat\Wirechat\Services\ListChats;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\EmojiCatalog;

/**
 * The viewer's own contact lists: make, change and delete them, and choose who
 * is in them. It opens in the same window as the settings.
 *
 * @phpstan-import-type ListChat from ListChats
 */
class Lists extends ModalComponent
{
    use HasPanel;
    use OffersEmojiCatalog;
    use OpensAsSettingsWindow;
    use ReauthorizesDialog;
    use ResolvesOwner;
    use SendsToasts;
    use Widget;

    /** How many group chats outside the list are offered at once; the search finds the others. */
    private const GROUPS_OFFERED = 50;

    /** Narrow screens show the lists or one editor; this is the editor of a new list. */
    #[Locked]
    public bool $creating = false;

    /** The list being edited; null edits a new one. */
    #[Locked]
    public ?int $editing = null;

    #[FlatInput]
    public mixed $name = '';

    #[Locked]
    public string $icon = ContactLists::ICON;

    #[Locked]
    public string $colour = 'sky';

    /** Text to look for among the people with a chat; the browser may send anything. */
    #[FlatInput]
    public mixed $search = '';

    #[FlatInput]
    public mixed $description = '';

    /** The list this one is inside; empty for none. */
    #[FlatInput]
    public mixed $parent = '';

    #[FlatInput]
    public mixed $showsChip = true;

    #[FlatInput]
    public mixed $isDefault = false;

    /** Text to look for across the lists. */
    #[FlatInput]
    public mixed $listSearch = '';

    /** Whether lists are being picked, to delete or merge them. */
    #[Locked]
    public bool $selecting = false;

    /** Ids of the picked lists, as the browser sent them. */
    public mixed $chosen = [];

    #[FlatInput]
    public mixed $memberSearch = '';

    #[FlatInput]
    public mixed $memberFilter = 'all';

    /** Text to look for among the group chats, in the list and outside it. */
    #[FlatInput]
    public mixed $groupSearch = '';

    /** Ids of the picked group chats. */
    public mixed $pickedGroups = [];

    /** Ids of the picked members of the open list. */
    public mixed $picked = [];

    /** Keys of the people picked to be added. */
    public mixed $adding = [];

    /** The list to copy or move the picked members to. */
    #[FlatInput]
    public mixed $target = '';

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);
        $this->initializePanel($this->panel);
        $this->authorizeDialog();
    }

    public function hydrate()
    {
        $this->hydrateReauthorizesDialog();
    }

    protected function authorizeDialog(): void
    {
        self::authorizeDialogAccess($this->panel(), []);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasContactLists(), 404);
    }

    public function create(): void
    {
        $this->back();
        $this->creating = true;
    }

    public function edit(mixed $list): void
    {
        $found = $this->lists()->find($this->settingsOwner(), $list);

        $this->back();
        $this->editing = $found->getKey();
        $this->loadForm($found);
    }

    public function back(): void
    {
        $this->reset('creating', 'editing', 'name', 'icon', 'colour', 'description', 'parent', 'showsChip', 'isDefault',
            'search', 'memberSearch', 'memberFilter', 'groupSearch',
            'picked', 'pickedGroups', 'adding', 'target');
        $this->resetValidation();
    }

    public function chooseIcon(mixed $icon): void
    {
        $chosen = EmojiCatalog::canonical($icon);
        abort_unless($chosen !== null, 422);
        $this->icon = $chosen;
    }

    public function chooseColour(mixed $colour): void
    {
        abort_unless(in_array($colour, ContactLists::COLOURS, true), 422);
        $this->colour = $colour;
    }

    public function save(): void
    {
        $new = $this->editing === null;
        $list = $this->lists()->save($this->settingsOwner(), [
            'name' => $this->name, 'icon' => $this->icon, 'colour' => $this->colour, 'description' => $this->description,
            'shows_chip' => (bool) $this->showsChip, 'is_default' => (bool) $this->isDefault,
            'parent_id' => is_string($this->parent) && ctype_digit($this->parent) ? (int) $this->parent : null,
        ], $this->editing === null ? null : $this->current());

        $this->changed();
        // Not edit(): what is searched and ticked in the open list stays.
        [$this->editing, $this->creating] = [$list->getKey(), false];
        $this->loadForm($this->current());
        $this->resetValidation();
        $this->notifyDone(__($new ? 'wirechat::toasts.list_created' : 'wirechat::toasts.list_saved'));
    }

    public function deleteList(mixed $withInner = false): void
    {
        abort_unless(is_bool($withInner), 422);

        $this->lists()->delete($this->settingsOwner(), $withInner, $this->current());
        $this->back();
        $this->changed();
        $this->notifyDone(__('wirechat::toasts.list_deleted'));
    }

    /** A list dragged to another place. */
    public function sortList(mixed $list, mixed $place): void
    {
        abort_unless(is_numeric($place), 422);

        $this->lists()->move($this->settingsOwner(), $this->lists()->find($this->settingsOwner(), $list), (int) $place);
        $this->changed();
        $this->notifyDone(__('wirechat::toasts.lists_ordered'));
    }

    /** The same by keyboard or button: one place up or down. */
    public function moveList(mixed $list, mixed $step): void
    {
        abort_unless($step === 1 || $step === -1, 422);

        $this->lists()->step($this->settingsOwner(), $this->lists()->find($this->settingsOwner(), $list), $step);
        $this->changed();
        $this->notifyDone(__('wirechat::toasts.lists_ordered'));
    }

    public function duplicate(): void
    {
        $copy = $this->lists()->duplicate($this->settingsOwner(), $this->current());
        $this->changed();
        $this->edit($copy->getKey());
        $this->notifyDone(__('wirechat::toasts.list_created'));
    }

    public function toggleSelecting(): void
    {
        $this->selecting = ! $this->selecting;
        $this->chosen = [];
        $this->resetValidation();
    }

    public function deleteChosen(): void
    {
        $lists = $this->chosenLists();
        abort_if($lists === [], 422);

        $this->lists()->delete($this->settingsOwner(), false, ...$lists);
        $this->finishSelecting($lists);
        $this->notifyDone(__('wirechat::toasts.lists_deleted'));
    }

    /** Merges the picked lists into the first of them. */
    public function mergeChosen(): void
    {
        $lists = $this->chosenLists();
        abort_if(count($lists) < 2, 422);

        $this->lists()->merge($this->settingsOwner(), ...$lists);
        $this->finishSelecting(array_slice($lists, 1));
        $this->edit($lists[0]->getKey());
        $this->notifyDone(__('wirechat::toasts.list_saved'));
    }

    public function markAllRead(): void
    {
        app(ListChats::class)->markRead($this->settingsOwner(), $this->panel(), $this->current());
        $this->changed();
        $this->notifyDone(__('wirechat::toasts.lists_read'));
    }

    public function muteAll(mixed $muted): void
    {
        abort_unless(is_bool($muted), 422);

        app(ListChats::class)->mute($this->settingsOwner(), $this->panel(), $this->current(), $muted ? 'forever' : null);
        $this->changed();
        $this->notifyDone(__($muted ? 'wirechat::toasts.lists_muted' : 'wirechat::toasts.lists_unmuted'));
    }

    public function archiveAll(mixed $archived): void
    {
        abort_unless($this->panel()->hasChatArchive(), 404);
        abort_unless(is_bool($archived), 422);

        app(ListChats::class)->archive($this->settingsOwner(), $this->panel(), $this->current(), $archived);
        $this->changed();
        $this->notifyDone(__($archived ? 'wirechat::toasts.lists_archived' : 'wirechat::toasts.lists_unarchived'));
    }

    /** Takes a group or one's own chat out of the open list, or puts it in. */
    public function toggleGroup(mixed $conversation): void
    {
        abort_unless(is_int($conversation) || is_string($conversation), 422);

        $entry = app(ListChats::class)->of($this->settingsOwner(), $this->panel())->get($conversation);
        abort_unless($entry !== null && $entry['peer'] === null, 403);

        $this->lists()->toggleChat($this->settingsOwner(), $this->current(), $entry['chat']);
        // Its tick is for the side of the list it has just left.
        $this->pickedGroups = array_values(array_diff($this->strings($this->pickedGroups), [(string) $entry['chat']->getKey()]));
        $this->changed();
        $this->notifyDone(__('wirechat::toasts.list_changed'));
    }

    public function addPickedGroups(): void
    {
        $this->changePickedGroups(true);
    }

    public function removePickedGroups(): void
    {
        $this->changePickedGroups(false);
    }

    /** Puts the picked group chats that are not in the list into it, or takes out those that are. */
    private function changePickedGroups(bool $add): void
    {
        $list = $this->current();
        $held = $list->chats()->pluck('conversation_id')->map(strval(...))->all();
        $groups = app(ListChats::class)->of($this->settingsOwner(), $this->panel())
            ->only($this->strings($this->pickedGroups))
            ->filter(fn (array $chat, int|string $id): bool => $chat['peer'] === null && in_array((string) $id, $held, true) !== $add);
        abort_if($groups->isEmpty(), 422);

        foreach ($groups as $entry) {
            $this->lists()->toggleChat($this->settingsOwner(), $list, $entry['chat']);
        }

        $this->reset('pickedGroups');
        $this->changed();
        $this->notifyDone(__('wirechat::toasts.list_changed'));
    }

    public function addChosenPeople(): void
    {
        $owner = $this->settingsOwner();
        // Looked up by key: a person picked before the search changed is still added.
        $people = collect($this->strings($this->adding))->take(ContactLists::MAX_MEMBERS)
            ->map(fn (string $key): ?Model => $this->lists()->partner($owner, $key))->filter();
        abort_if($people->isEmpty(), 422);

        $list = $this->current();

        foreach ($people as $peer) {
            $this->lists()->add($owner, $list, $peer);
        }

        $this->reset('adding', 'search');
        $this->changed();
        $this->notifyDone(__('wirechat::toasts.list_changed'));
    }

    public function removePerson(mixed $member): void
    {
        $this->lists()->remove($this->current(), $member);
        $this->picked = array_values(array_diff($this->strings($this->picked), array_map(strval(...), $this->ids([$member]))));
        $this->changed();
        $this->notifyDone(__('wirechat::toasts.list_changed'));
    }

    public function removePicked(): void
    {
        $this->lists()->removeMany($this->current(), $this->ids($this->picked));
        $this->reset('picked');
        $this->changed();
        $this->notifyDone(__('wirechat::toasts.list_changed'));
    }

    public function copyPicked(mixed $move): void
    {
        abort_unless(is_bool($move), 422);

        $from = $this->current();
        $to = $this->lists()->find($this->settingsOwner(), $this->target);
        abort_if($to->is($from), 422);

        $members = $this->ids($this->picked);
        $this->lists()->copy($from, $to, $members);

        if ($move) {
            $this->lists()->removeMany($from, $members);
        }

        $this->reset('picked', 'target');
        $this->changed();
        $this->notifyDone(__('wirechat::toasts.list_changed'));
    }

    /** Picks every member that the search and the filter leave. */
    public function pickShown(): void
    {
        $shown = $this->shownMembers($this->current())->map(fn (ContactListMember $member): string => (string) $member->getKey())->all();
        // What was picked under another search stays picked.
        $this->picked = array_values(array_unique([...$this->strings($this->picked), ...$shown]));
    }

    public function render()
    {
        $owner = $this->settingsOwner();
        $panel = $this->panel();
        $lists = $this->lists()->of($owner)->load('members', 'chats');
        $current = $this->editing === null ? null : $this->current();
        $members = $current === null ? collect() : $this->lists()->members($current);
        $listed = $members->map(fn ($member): string => MorphClassResolver::encode($member->peer_type).'.'.$member->peer_id)->flip();
        $listChats = app(ListChats::class);
        $chats = $listChats->of($owner, $panel);
        // What is in the inner lists counts for the outer ones too, each chat once.
        $totals = $lists->mapWithKeys(function (ContactList $list) use ($lists, $listChats, $chats): array {
            $own = $listChats->in($lists->whereIn('id', $this->lists()->subtree($lists, $list->getKey())), $chats);

            return [$list->getKey() => ['chats' => $own->count(), 'unread' => $own->sum('unread'), 'archived' => $own->where('archived', true)->count()]];
        });

        $matching = $this->matching($lists)->modelKeys();
        // Groups and one's own chat: what is put in by itself, not as a person.
        $groups = $chats->filter(fn (array $chat): bool => $chat['peer'] === null)->map(fn (array $chat, int|string $id): array => [
            'id' => $id,
            'name' => (string) ($chat['chat']->isGroup() ? $chat['chat']->group?->name : $owner->getAttribute('wirechat_name')),
        ]);
        $held = $current === null ? collect() : $lists->firstWhere('id', $current->getKey())->chats->pluck('conversation_id');
        $groupSearch = $this->text($this->groupSearch);
        $foundGroups = $groupSearch === '' ? $groups : $groups->filter(fn (array $group): bool => Str::contains($group['name'], $groupSearch, ignoreCase: true));
        $pickedGroups = $this->strings($this->pickedGroups);
        $pickedIn = $groups->only($held->all())->keys()->filter(fn (int|string $id): bool => in_array((string) $id, $pickedGroups, true))->count();
        $hasInner = $current !== null && $lists->contains('parent_id', $current->getKey());

        return view('wirechat::livewire.chats.lists', [
            'rows' => array_values(array_filter($this->lists()->tree($lists), fn (array $row): bool => in_array($row['list']->getKey(), $matching, true))),
            'matches' => count($matching),
            'parents' => $this->lists()->parentsFor($lists, $current),
            'hasInner' => $hasInner,
            'confirmAll' => __('wirechat::lists.confirm_all').($hasInner ? ' '.__('wirechat::lists.inner_too') : ''),
            'chosenCount' => count((array) $this->chosen),
            'pickedCount' => count((array) $this->picked),
            'addingCount' => count((array) $this->adding),
            'groups' => $foundGroups->only($held->all()),
            'otherGroups' => $foundGroups->except($held->all())->take(self::GROUPS_OFFERED),
            'groupCount' => $groups->count(),
            'groupsFound' => $foundGroups->isNotEmpty(),
            'pickedGroupsIn' => $pickedIn,
            'pickedGroupsOut' => $groups->except($held->all())->keys()->filter(fn (int|string $id): bool => in_array((string) $id, $pickedGroups, true))->count(),
            'listCount' => $lists->count(),
            'listing' => ! $this->selecting && $this->text($this->listSearch) === '',
            'totals' => $totals,
            'others' => $lists->reject(fn (ContactList $list): bool => $list->getKey() === $this->editing),
            'members' => $current === null ? collect() : $this->shownMembers($current, $chats),
            'memberCount' => $members->count(),
            // Sent along to "New group": with other people on the list it is another dialog,
            // so that one kept from before does not show those of then.
            'listPeople' => md5($members->pluck('id')->implode('.')),
            'states' => $chats->filter(fn (array $chat): bool => $chat['peer'] !== null)->keyBy('peer'),
            'found' => $current === null ? collect() : $this->found()->reject(fn (Model $person, string $key): bool => $listed->has($key)),
            'searching' => $this->text($this->search) !== '',
            ...$this->pickerData(),
            'colours' => ContactLists::COLOURS,
            'nameLength' => ContactLists::NAME_LENGTH,
            'descriptionLength' => ContactLists::DESCRIPTION_LENGTH,
            'archive' => $panel->hasChatArchive(),
            'offersGroup' => $members->isNotEmpty() && $panel->hasGroups() && $panel->hasCreateGroupAction() && Access::createGroups($owner),
        ]);
    }

    /**
     * The lists whose name, description or people hold the searched text.
     *
     * @param  EloquentCollection<int, ContactList>  $lists
     * @return EloquentCollection<int, ContactList>
     */
    private function matching(EloquentCollection $lists): EloquentCollection
    {
        $search = $this->text($this->listSearch);

        if ($search === '') {
            return $lists;
        }

        // Names are encrypted in the database, so they are compared here.
        return $lists->filter(fn (ContactList $list): bool => Str::contains($list->name.' '.$list->description, $search, ignoreCase: true)
            || $this->lists()->members($list)->contains(fn (ContactListMember $member): bool => Str::contains((string) $member->peer?->getAttribute('wirechat_name'), $search, ignoreCase: true)));
    }

    /**
     * @param  Collection<int|string, ListChat>|null  $chats
     * @return Collection<int, ContactListMember>
     */
    private function shownMembers(ContactList $list, ?Collection $chats = null): Collection
    {
        $search = $this->text($this->memberSearch);
        $filter = in_array($this->memberFilter, ['unread', 'muted', 'archived'], true) ? $this->memberFilter : null;
        $states = $filter === null ? collect() : ($chats ?? app(ListChats::class)->of($this->settingsOwner(), $this->panel()))->keyBy('peer');

        return $this->lists()->members($list)->filter(fn (ContactListMember $member): bool => ($search === '' || Str::contains((string) $member->peer?->getAttribute('wirechat_name'), $search, ignoreCase: true)
            || (ltrim($search, '@') !== '' && Str::contains((string) $member->peer?->getAttribute('wirechat_username'), ltrim($search, '@'), ignoreCase: true)))
            && ($filter === null || (bool) ($states[ListChats::key($member->peer_type, $member->peer_id)][$filter] ?? false)))->values();
    }

    /** @return list<ContactList> The picked lists, in the order they are shown in. */
    private function chosenLists(): array
    {
        $ids = $this->ids($this->chosen);
        // As shown: a list comes before the lists inside it, so a merge never goes into one that is to go.
        $shown = array_column($this->lists()->tree($this->lists()->of($this->settingsOwner())), 'list');

        return array_values(array_filter($shown, fn (ContactList $list): bool => in_array($list->getKey(), $ids, true)));
    }

    /** @param  array<int, ContactList>  $gone */
    private function finishSelecting(array $gone): void
    {
        $this->toggleSelecting();

        if (in_array($this->editing, array_map(fn (ContactList $list) => $list->getKey(), $gone), true)) {
            $this->back();
        }

        $this->changed();
    }

    /** @return list<int> */
    private function ids(mixed $input): array
    {
        return array_values(array_map(intval(...), array_filter($this->strings($input), ctype_digit(...))));
    }

    /** @return list<string> */
    private function strings(mixed $input): array
    {
        return array_values(array_map(strval(...), array_filter(is_array($input) ? $input : [], is_scalar(...))));
    }

    private function text(mixed $input): string
    {
        return is_string($input) ? mb_substr(trim($input), 0, 100) : '';
    }

    /** @return Collection<string, Model> */
    private function found(): Collection
    {
        return $this->lists()->partners($this->settingsOwner(), $this->panel(), is_string($this->search) ? $this->search : '')
            ->keyBy(fn (Model $person): string => MorphClassResolver::encode($person->getMorphClass()).'.'.$person->getKey());
    }

    private function loadForm(ContactList $list): void
    {
        [$this->name, $this->icon, $this->colour] = [$list->name, $list->icon, $list->colour];
        [$this->description, $this->showsChip, $this->isDefault] = [(string) $list->description, $list->shows_chip, $list->is_default];
        $this->parent = (string) $list->parent_id;
    }

    private function current(): ContactList
    {
        return $this->lists()->find($this->settingsOwner(), $this->editing);
    }

    private function changed(): void
    {
        $this->dispatch('wirechat-lists-changed');
    }

    private function lists(): ContactLists
    {
        return app(ContactLists::class);
    }
}
