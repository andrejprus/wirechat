<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\NotificationSetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\Settings\UserSettings;

class Notifications extends SettingsPage
{
    #[Locked]
    public bool $enabled = true;

    #[Locked]
    public bool $messages = true;

    #[Locked]
    public bool $groups = true;

    #[Locked]
    public bool $previews = true;

    #[Locked]
    public bool $sound = true;

    #[\Override]
    protected function toastsWhenBusy(string $methodName): bool
    {
        return $methodName === 'toggleNotificationSetting';
    }

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $this->showSettings(Wirechat::settings($this->settingsOwner()));
    }

    private function showSettings(UserSettings $settings): void
    {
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

        $owner = $this->settingsOwner();
        if ($setting !== NotificationSetting::ENABLED) {
            $current = Wirechat::settings($owner);
            if (! $current->notifications_enabled) {
                // Another tab may have disabled notifications while this one was open.
                $this->showSettings($current);

                return;
            }
        }

        // Apply the intent shown by this switch, then display the saved values.
        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($owner, [
            $setting->setting()->value => ! $this->{$setting->value},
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
        $panel = $this->panel();

        return view('wirechat::livewire.chats.settings.notifications', [
            'offerBrowserNotifications' => $this->enabled && $panel?->hasWebPushNotifications() && $panel->hasBroadcasting(),
        ]);
    }
}
