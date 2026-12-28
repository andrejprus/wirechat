<?php

declare(strict_types=1);

namespace App\Moderation;

/** Whom an announcement is for. */
enum AnnouncementAudience: string
{
    case All = 'all';
    case Locale = 'locale';
    case Country = 'country';
    case Group = 'group';
}
