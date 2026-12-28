<?php

namespace Wirechat\Wirechat\Enums;

/**
 * Keys of the settings stored per user. Mirrors the properties of UserSettings.
 */
enum UserSetting: string
{
    case NOTIFICATIONS = 'notifications_enabled';
    case DIRECT_MESSAGE_NOTIFICATIONS = 'direct_message_notifications_enabled';
    case GROUP_MESSAGE_NOTIFICATIONS = 'group_message_notifications_enabled';
    case NOTIFICATION_PREVIEWS = 'notification_previews_enabled';
    case NOTIFICATION_CONTENT = 'notification_content';
    case SOUND = 'sound_enabled';
    case READ_RECEIPTS = 'read_receipts_enabled';
    case GROUPS_CAN_ADD_ME = 'groups_can_add_me';
    case REMOVE_PHOTO_LOCATION = 'remove_photo_location';
}
