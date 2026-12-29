<?php

declare(strict_types=1);

namespace App\Moderation;

/** What an administrator does to one member of a group. The values are sent by the browser and name the journal entries. */
enum MemberChange: string
{
    case Remove = 'remove';
    case Ban = 'ban';
    case Unban = 'unban';
    case Promote = 'promote';
    case Demote = 'demote';
    case Owner = 'owner';
    case ReadOnly = 'read_only';
    case Write = 'write';

    public function isDanger(): bool
    {
        return $this === self::Remove || $this === self::Ban;
    }

    /** It is confirmed with a reason and the password. */
    public function needsReason(): bool
    {
        return $this->isDanger() || $this === self::Owner;
    }

    /** The owner hands the group over first. */
    public function isRefusedForOwner(): bool
    {
        return $this->isDanger() || $this === self::Promote || $this === self::Demote;
    }

    /** Limits or gives back writing: kept beside the membership, which stays as it is. */
    public function isWritingLimit(): bool
    {
        return $this === self::ReadOnly || $this === self::Write;
    }

    public function journalAction(): string
    {
        return $this === self::Write ? 'member_writes_again' : 'member_'.$this->value;
    }
}
