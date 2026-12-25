<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\UserSetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

class SecurityPrivacy extends SettingsPage
{
    public bool $groupsCanAddMe = true;

    public bool $readReceipts = true;

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $settings = Wirechat::settings($this->settingsOwner());

        $this->groupsCanAddMe = $settings->groups_can_add_me;
        $this->readReceipts = $settings->read_receipts_enabled;
    }

    public function toggleGroupsCanAddMe(): void
    {
        $this->groupsCanAddMe = ! $this->groupsCanAddMe;

        app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [
            UserSetting::GROUPS_CAN_ADD_ME->value => $this->groupsCanAddMe,
        ]);
    }

    public function toggleReadReceipts(): void
    {
        $this->readReceipts = ! $this->readReceipts;

        app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [
            UserSetting::READ_RECEIPTS->value => $this->readReceipts,
        ]);
    }

    protected function settingsOwner(): Model
    {
        $owner = auth()->user();

        abort_unless($owner instanceof Model, 401);

        return $owner;
    }

    public function render()
    {
        return view('wirechat::livewire.chats.settings.security-privacy');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        return ['appName' => config('app.name', __('wirechat::chat.labels.this_app'))];
    }
}
