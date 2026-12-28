<?php

namespace Wirechat\Wirechat\Enums;

/** The settings with an audience and exceptions. */
enum PrivacySetting: string
{
    case MESSAGES = 'messages';
    case VOICE_MESSAGES = 'voice_messages';
    case GROUPS = 'groups';
    case PROFILE_PHOTO = 'profile_photo';
    case FORWARDS = 'forwarded_messages';
    /** What an account says about itself, beyond name, username and photo. */
    case PROFILE = 'profile';
    case MARITAL_STATUS = 'marital_status';

    /** Whom the setting lets through until the person says otherwise. */
    public function defaultAudience(): LastSeenVisibility
    {
        return $this === self::MARITAL_STATUS ? LastSeenVisibility::CONTACTS : LastSeenVisibility::EVERYBODY;
    }

    /** Whether "contacts" means confirmed friends, not merely people with a chat. */
    public function countsFriendsOnly(): bool
    {
        return $this === self::PROFILE || $this === self::MARITAL_STATUS;
    }
}
