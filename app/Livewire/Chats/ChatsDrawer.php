<?php

namespace Wirechat\Wirechat\Livewire\Chats;

use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Modals\Concerns\ManagesDialogStack;

class ChatsDrawer extends Component
{
    use ManagesDialogStack;

    private const SETTINGS_LIST = 'wirechat.chats.settings';

    #[Locked]
    public ?string $panel = null;

    #[Locked]
    public bool $embedded = false;

    #[Locked]
    public ?string $activeDrawerComponent = null;

    /** Only the server may fill this: every entry is mounted as a component. */
    #[Locked]
    public array $drawerComponents = [];

    public function resetState(): void
    {
        $this->drawerComponents = [];
        $this->activeDrawerComponent = null;
    }

    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'dispatchCloseEvent' => true,
            'destroyOnClose' => true,
        ];
    }

    #[On('openChatListDrawer')]
    public function openChatListDrawer($component, $arguments = [], $modalAttributes = []): void
    {
        $dialog = $this->dialogEntry($component, $arguments, $modalAttributes, $this->panel);
        if ($dialog === null) {
            return;
        }

        [$id, $entry] = $dialog;
        $entry['attributes'] = $entry['arguments']; // Published drawers may still read this key.

        // A section asked for from outside the settings opens in their window, above the list.
        // The list is named as its own rows name it, so that both mean the same child.
        if ($this->drawerComponents === [] && $component !== self::SETTINGS_LIST
            && ($entry['modalAttributes']['withList'] ?? false) === true
            && ($entry['modalAttributes']['settingsWindow'] ?? false) === true) {
            $list = $this->dialogEntry(self::SETTINGS_LIST, array_intersect_key($arguments, ['widget' => true, 'panel' => true]), [], $this->panel);
            if ($list !== null) {
                [$listId, $listEntry] = $list;
                $listEntry['attributes'] = $listEntry['arguments'];
                $this->drawerComponents[$listId] = $listEntry;
            }
        }

        // Bring a reused child to the top without changing its Livewire key.
        unset($this->drawerComponents[$id]);
        $this->drawerComponents[$id] = $entry;
        $this->activeDrawerComponent = $id;

        $this->dispatch('activeChatListDrawerComponentChanged', id: $id);
    }

    #[On('destroyChatListDrawer')]
    public function destroyChatListDrawer($id): void
    {
        $this->forgetDialog($this->drawerComponents, $this->activeDrawerComponent, $id);
    }

    public function returnToDialog($id, $previous, $destroySkipped = false): void
    {
        $this->restoreDialog($this->drawerComponents, $this->activeDrawerComponent, $id, $previous, $destroySkipped);
    }

    public function render()
    {
        return view('wirechat::livewire.chats.drawer', ['panes' => $this->panes($this->drawerComponents)]);
    }
}
