<?php

namespace App\Livewire\Account;

use Illuminate\View\View;
use Wirechat\Wirechat\Livewire\Chats\Settings\SettingsPage;

class Language extends SettingsPage
{
    public function render(): View
    {
        return view('app::settings.language');
    }
}
