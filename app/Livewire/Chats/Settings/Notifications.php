<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\NotificationSetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\WirechatSettingsManager;

class Notifications extends SettingsPage
{
    public bool $enabled = true;

    public bool $messages = true;

    public bool $groups = true;

    public bool $previews = true;

    public bool $sound = true;

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $owner = $this->settingsOwner();
        $settings = Wirechat::settings($owner);

        $this->enabled = $settings->notifications_enabled;
        $this->messages = $settings->direct_message_notifications_enabled;
        $this->groups = $settings->group_message_notifications_enabled;
        $this->previews = $settings->notification_previews_enabled;
        $this->sound = $settings->sound_enabled;
    }

    public function toggleNotificationSetting(NotificationSetting|string $setting): void
    {
        $setting = $setting instanceof NotificationSetting ? $setting : NotificationSetting::tryFrom($setting);

        if ($setting === null) {
            return;
        }

        // While notifications are off the other rows are locked, so their stored values survive.
        // The stored value decides: public properties can be changed by the client.
        if ($setting !== NotificationSetting::ENABLED && ! Wirechat::settings($this->settingsOwner())->notifications_enabled) {
            return;
        }

        $this->{$setting->value} = ! $this->{$setting->value};

        app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [
            $setting->setting()->value => $this->{$setting->value},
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
        return view('wirechat::livewire.chats.settings.notifications');
    }
}
