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
    case DATE_FORMAT = 'date_format';
    case TIME_FORMAT = 'time_format';
    case SOUND = 'sound_enabled';
    case READ_RECEIPTS = 'read_receipts_enabled';
    case TYPING_INDICATOR = 'typing_indicator_enabled';
    case GROUPS_CAN_ADD_ME = 'groups_can_add_me';
    case WAITING_REPLY_AFTER = 'waiting_reply_after';
    case AUTO_ARCHIVE_AFTER = 'auto_archive_after';
}
