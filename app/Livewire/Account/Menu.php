<?php

namespace App\Livewire\Account;

use App\Services\Account\AccountMenu;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;

/** The signed-in account in the top corner of the chat window: its photo and menu. */
class Menu extends Component
{
    use HasPanel;

    #[Locked]
    public bool $widget = false;

    public function isWidget(): bool
    {
        return $this->widget;
    }

    public function render(): View
    {
        return view('app::account-menu', app(AccountMenu::class)->status($this->panel(), auth()->user()));
    }
}
