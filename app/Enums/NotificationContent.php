<?php

namespace Wirechat\Wirechat\Enums;

/** What a notification of a new message tells whoever can see the screen. */
enum NotificationContent: string
{
    case NAME_AND_TEXT = 'name_text';
    case NAME = 'name';
    case COUNT = 'count';
    case GENERIC = 'generic';
    /** Says no more than the generic one, and stays off a locked screen. */
    case HIDDEN = 'hidden';

    public function showsText(): bool
    {
        return $this === self::NAME_AND_TEXT;
    }

    /** One notification for the whole account, naming nobody. */
    public function isAnonymous(): bool
    {
        return in_array($this, [self::COUNT, self::GENERIC, self::HIDDEN], true);
    }
}
