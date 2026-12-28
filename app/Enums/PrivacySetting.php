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
}
