<?php

namespace App\Livewire\Account;

use Illuminate\View\View;
use Wirechat\Wirechat\Livewire\Chats\Settings\SettingsPage;

class ChatAppearance extends SettingsPage
{
    public function render(): View
    {
        abort_if($this->isWidget(), 404);

        return view('app::settings.chat-appearance', [
            'hasSolidColorTone' => $this->panel()?->hasSolidColorTone(),
        ]);
    }
}
