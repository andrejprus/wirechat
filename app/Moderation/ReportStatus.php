<?php

declare(strict_types=1);

namespace App\Moderation;

/** Where a report stands. */
enum ReportStatus: string
{
    case New = 'new';
    case Working = 'working';
    case Resolved = 'resolved';
    case Rejected = 'rejected';
}
