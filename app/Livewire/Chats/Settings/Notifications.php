<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\NotificationContent;
use Wirechat\Wirechat\Enums\NotificationSetting;
use Wirechat\Wirechat\Enums\UserSetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\Settings\UserSettings;

class Notifications extends SettingsPage
{
    use SendsToasts;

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

    #[Locked]
    public string $content = 'name_text';

    #[\Override]
    protected function toastsWhenBusy(string $methodName): bool
    {
        return in_array($methodName, ['toggleNotificationSetting', 'setNotificationContent'], true);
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
        $this->content = $settings->notificationContent()->value;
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
        $values = [$setting->setting()->value => ! $this->{$setting->value}];
        if ($setting === NotificationSetting::PREVIEWS) {
            $values[UserSetting::NOTIFICATION_CONTENT->value] = ($this->previews ? NotificationContent::NAME : NotificationContent::NAME_AND_TEXT)->value;
        }
        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($owner, $values));
        $this->notifyDone(__('wirechat::toasts.notifications_saved'));
    }

    public function setNotificationContent(mixed $content): void
    {
        $content = is_string($content) ? NotificationContent::tryFrom($content) : null;

        abort_unless($content !== null, 422);

        $owner = $this->settingsOwner();
        $current = Wirechat::settings($owner);
        if (! $current->notifications_enabled) {
            $this->showSettings($current);

            return;
        }

        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($owner, [
            UserSetting::NOTIFICATION_CONTENT->value => $content->value,
            UserSetting::NOTIFICATION_PREVIEWS->value => $content->showsText(),
        ]));
        $this->notifyDone(__('wirechat::toasts.notifications_saved'));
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
            'contentChoices' => array_column(NotificationContent::cases(), 'value'),
            'contentGlyphs' => [
                NotificationContent::NAME_AND_TEXT->value => 'chat',
                NotificationContent::NAME->value => 'user',
                NotificationContent::COUNT->value => 'list',
                NotificationContent::GENERIC->value => 'bell',
                NotificationContent::HIDDEN->value => 'lock',
            ],
            'offerBrowserNotifications' => $this->enabled && $panel?->hasWebPushNotifications() && $panel->hasBroadcasting(),
        ]);
    }
}
