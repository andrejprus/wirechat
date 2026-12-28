<?php

declare(strict_types=1);

namespace App\Moderation;

/** What waits for a second administrator. */
enum ApprovalKind: string
{
    case AccountRemove = 'account_remove';
    case GroupRemove = 'group_remove';
    case GroupMerge = 'group_merge';
    case Restrict = 'restrict';
    case Appeal = 'appeal';
}
