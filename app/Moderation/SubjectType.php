<?php

declare(strict_types=1);

namespace App\Moderation;

/** Whom a restriction case is about, as the restrictions table stores it. */
enum SubjectType: string
{
    case User = 'user';
    case Group = 'group';
}
