<?php

namespace Wirechat\Wirechat\Actions\Invites;

use Closure;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Support\WriteTransaction;

/** Revokes a group's primary invite links and makes a new one in their place. */
class ReplacePrimaryInvite
{
    /**
     * @param  Closure(): MorphMany<Invite, Group>  $primary  The group's active primary links.
     * @param  Closure(): Invite  $create
     */
    public function handle(Conversation $conversation, Closure $primary, Closure $create): Invite
    {
        return WriteTransaction::run($conversation, function () use ($primary, $create): Invite {
            $primary()->useWritePdo()->get()->each(fn (Invite $invite) => $invite->revoke());

            return $create();
        });
    }
}
