<?php

namespace Wirechat\Wirechat\Livewire\Chats;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ContactLists;
use Wirechat\Wirechat\Support\Access;

/**
 * The viewer's own contact lists: make, change and delete them, and choose who
 * is in them. It opens in the same window as the settings.
 */
class Lists extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use Widget;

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

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'settingsWindow' => true,
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => true,
            'closeOnClickAway' => true,
        ];
    }

    public function create(): void
    {
        $this->back();
        $this->creating = true;
    }

    public function edit(mixed $list): void
    {
        $found = $this->lists()->find($this->owner(), $list);

        $this->editing = $found->getKey();
        [$this->name, $this->icon, $this->colour] = [$found->name, $found->icon, $found->colour];
        $this->search = '';
        $this->resetValidation();
    }

    public function back(): void
    {
        $this->reset('creating', 'editing', 'name', 'icon', 'colour', 'search');
        $this->resetValidation();
    }

    public function chooseIcon(mixed $icon): void
    {
        abort_unless(ContactLists::isEmoji($icon), 422);
        $this->icon = $icon;
    }

    public function chooseColour(mixed $colour): void
    {
        abort_unless(in_array($colour, ContactLists::COLOURS, true), 422);
        $this->colour = $colour;
    }

    public function save(): void
    {
        $list = $this->lists()->save($this->owner(), $this->name, $this->icon, $this->colour, $this->editing === null ? null : $this->current());

        $this->changed();
        $this->edit($list->getKey());
    }

    public function deleteList(): void
    {
        $this->lists()->delete($this->current());
        $this->back();
        $this->changed();
    }

    public function addPerson(mixed $person): void
    {
        abort_unless(is_string($person), 422);

        // Only one of the people just found; add() checks the chat again.
        $peer = $this->found()->get($person);
        abort_unless($peer !== null, 422);

        $this->lists()->add($this->owner(), $this->current(), $peer);
        $this->search = '';
        $this->changed();
    }

    public function removePerson(mixed $member): void
    {
        $this->lists()->remove($this->current(), $member);
        $this->changed();
    }

    public function render()
    {
        $current = $this->editing === null ? null : $this->current();
        $members = $current === null ? collect() : $this->lists()->members($current);
        $listed = $members->map(fn ($member): string => MorphClassResolver::encode($member->peer_type).'.'.$member->peer_id)->flip();
        $panel = $this->panel();

        return view('wirechat::livewire.chats.lists', [
            'lists' => $this->lists()->of($this->owner()),
            'members' => $members,
            'found' => $current === null ? collect() : $this->found()->reject(fn (Model $person, string $key): bool => $listed->has($key)),
            'searching' => is_string($this->search) && trim($this->search) !== '',
            ...$this->pickerData(),
            'colours' => ContactLists::COLOURS,
            'nameLength' => ContactLists::NAME_LENGTH,
            'offersGroup' => $members->isNotEmpty() && $panel->hasGroups() && $panel->hasCreateGroupAction() && Access::createGroups($this->owner()),
        ]);
    }

    /** @return array<string, mixed> What the emoji catalogue shows its categories and search in. */
    private function pickerData(): array
    {
        $labels = __('wirechat::chat.emoji_picker');
        $russian = app()->getLocale() === 'ru';

        return [
            'emojiPickerI18n' => is_array($labels) ? $labels : __('wirechat::chat.emoji_picker', locale: 'en'),
            // Russian words find emoji in Russian; other languages search the English ones.
            'emojiData' => $russian ? 'data-ru.json' : 'data.json',
            'emojiLocale' => $russian ? 'ru' : null,
        ];
    }

    /** @return Collection<string, Model> */
    private function found(): Collection
    {
        return $this->lists()->partners($this->owner(), $this->panel(), is_string($this->search) ? $this->search : '')
            ->keyBy(fn (Model $person): string => MorphClassResolver::encode($person->getMorphClass()).'.'.$person->getKey());
    }

    private function current(): ContactList
    {
        return $this->lists()->find($this->owner(), $this->editing);
    }

    private function changed(): void
    {
        $this->dispatch('wirechat-lists-changed');
    }

    private function lists(): ContactLists
    {
        return app(ContactLists::class);
    }

    private function owner(): Model
    {
        $owner = auth()->user();
        abort_unless($owner instanceof Model, 401);

        return $owner;
    }
}
