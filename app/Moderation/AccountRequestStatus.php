<?php

declare(strict_types=1);

namespace App\Moderation;

/** Where a request to delete an account stands. */
enum AccountRequestStatus: string
{
    case New = 'new';
    case Done = 'done';
    case Rejected = 'rejected';
}
