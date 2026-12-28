<?php

declare(strict_types=1);

namespace App\Moderation;

/** The kind of a restriction case, as the restrictions table stores it. */
enum RestrictionType: string
{
    case Warning = 'warning';
    case ReadOnly = 'read_only';
    case Partial = 'partial';
    case Temporary = 'temporary';
    case Permanent = 'permanent';
    case Password = 'password';
    case Email = 'email';
    /** Of a group only. */
    case Closed = 'closed';
}
