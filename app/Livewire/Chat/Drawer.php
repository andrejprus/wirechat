<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Livewire\Attributes\On;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Modals\Concerns\HoldsDrawerStack;
use Wirechat\Wirechat\Livewire\Modals\Concerns\ManagesDialogStack;

class Drawer extends Component
{
    use HoldsDrawerStack;
    use ManagesDialogStack;

    #[On('openChatDrawer')]
    public function openChatDrawer($component, $arguments = [], $modalAttributes = []): void
    {
        $dialog = $this->dialogEntry($component, $arguments, $modalAttributes, $this->panel);
        if ($dialog === null) {
            return;
        }

        [$id, $entry] = $dialog;

        $this->pushDrawer($id, $entry);

        $this->dispatch('activeChatDrawerComponentChanged', id: $id);
    }

    #[On('destroyChatDrawer')]
    public function destroyChatDrawer($id): void
    {
        $this->forgetDialog($this->drawerComponents, $this->activeDrawerComponent, $id);
    }

    public function render()
    {
        return view('wirechat::livewire.chat.drawer', ['panes' => $this->panes($this->drawerComponents)]);
    }
}
