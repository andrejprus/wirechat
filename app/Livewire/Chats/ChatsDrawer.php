<?php

namespace Wirechat\Wirechat\Livewire\Chats;

use Livewire\Attributes\On;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Modals\Concerns\HoldsDrawerStack;
use Wirechat\Wirechat\Livewire\Modals\Concerns\ManagesDialogStack;

class ChatsDrawer extends Component
{
    use HoldsDrawerStack;
    use ManagesDialogStack;

    private const SETTINGS_LIST = 'wirechat.chats.settings';

    #[On('openChatListDrawer')]
    public function openChatListDrawer($component, $arguments = [], $modalAttributes = []): void
    {
        $dialog = $this->dialogEntry($component, $arguments, $modalAttributes, $this->panel);
        if ($dialog === null) {
            return;
        }

        [$id, $entry] = $dialog;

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

        $this->pushDrawer($id, $entry);

        $this->dispatch('activeChatListDrawerComponentChanged', id: $id);
    }

    #[On('destroyChatListDrawer')]
    public function destroyChatListDrawer($id): void
    {
        $this->forgetDialog($this->drawerComponents, $this->activeDrawerComponent, $id);
    }

    public function render()
    {
        return view('wirechat::livewire.chats.drawer', ['panes' => $this->panes($this->drawerComponents)]);
    }
}
