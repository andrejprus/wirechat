<?php

declare(strict_types=1);

namespace App\Moderation;

/** Where an appeal stands; all but the first are decisions. */
enum AppealStatus: string
{
    case New = 'new';
    case Upheld = 'upheld';
    case Shortened = 'shortened';
    case Replaced = 'replaced';
    case Revoked = 'revoked';
}
