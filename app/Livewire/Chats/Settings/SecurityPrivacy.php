<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\UserSetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

class SecurityPrivacy extends SettingsPage
{
    #[Locked]
    public bool $groupsCanAddMe = true;

    #[Locked]
    public bool $readReceipts = true;

    #[\Override]
    protected function toastsWhenBusy(string $methodName): bool
    {
        return in_array($methodName, ['toggleGroupsCanAddMe', 'toggleReadReceipts'], true);
    }

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $this->showSettings(Wirechat::settings($this->settingsOwner()));
    }

    private function showSettings(UserSettings $settings): void
    {
        $this->groupsCanAddMe = $settings->groups_can_add_me;
        $this->readReceipts = $settings->read_receipts_enabled;
    }

    public function toggleGroupsCanAddMe(): void
    {
        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [
            UserSetting::GROUPS_CAN_ADD_ME->value => ! $this->groupsCanAddMe,
        ]));
    }

    public function toggleReadReceipts(): void
    {
        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [
            UserSetting::READ_RECEIPTS->value => ! $this->readReceipts,
        ]));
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
