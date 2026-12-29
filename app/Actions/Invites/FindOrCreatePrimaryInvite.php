<?php

namespace Wirechat\Wirechat\Actions\Invites;

use Closure;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Support\WriteTransaction;

/** Returns a group's primary invite link, and makes one if it has none. */
class FindOrCreatePrimaryInvite
{
    /**
     * @param  Closure(): MorphMany<Invite, Group>  $primary  The group's active primary links.
     * @param  Closure(): Invite  $create
     */
    public function handle(Conversation $conversation, Closure $primary, Closure $create): Invite
    {
        // Opening a dialog only takes the write lock when the link is missing.
        return $primary()->first()
            ?? WriteTransaction::run($conversation, fn (): Invite => $primary()->useWritePdo()->first() ?? $create());
    }
}
