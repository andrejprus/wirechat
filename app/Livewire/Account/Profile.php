<?php

namespace App\Livewire\Account;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Wirechat\Wirechat\Livewire\Chats\Settings\SettingsPage;

class Profile extends SettingsPage
{
    // Let validation handle malformed Livewire input before it reaches the model.
    public mixed $name = '';

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $this->name = $this->account()->name;
    }

    public function save(): void
    {
        $user = $this->account();
        if (is_string($this->name)) {
            $this->name = Str::squish($this->name);
        }

        $data = $this->validate(
            ['name' => ['bail', 'required', 'string', 'max:255']],
            __('app::auth.validation'),
            __('app::auth.attributes'),
        );

        $user->update(['name' => $data['name']]);
        $this->dispatch('wc-profile-updated');
        $this->closeChatListDrawer();
    }

    private function account(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);

        return $user;
    }

    public function render(): View
    {
        return view('app::settings.profile', ['account' => $this->account()]);
    }
}
