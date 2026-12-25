<?php

namespace Wirechat\Wirechat\Enums;

/**
 * Toggles on the notification settings screen, named after the component properties.
 */
enum NotificationSetting: string
{
    case ENABLED = 'enabled';
    case MESSAGES = 'messages';
    case GROUPS = 'groups';
    case PREVIEWS = 'previews';
    case SOUND = 'sound';

    public function setting(): UserSetting
    {
        return match ($this) {
            self::ENABLED => UserSetting::NOTIFICATIONS,
            self::MESSAGES => UserSetting::DIRECT_MESSAGE_NOTIFICATIONS,
            self::GROUPS => UserSetting::GROUP_MESSAGE_NOTIFICATIONS,
            self::PREVIEWS => UserSetting::NOTIFICATION_PREVIEWS,
            self::SOUND => UserSetting::SOUND,
        };
    }
}
