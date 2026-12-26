<?php

namespace Wirechat\Wirechat\Livewire\Pages;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;

class Chats extends Component
{
    use HasPanel;

    public function render()
    {

        return view('wirechat::livewire.pages.chats')
            ->title(__('wirechat::chats.labels.heading'))
            ->layout($this->panel()->getLayout());

    }
}
