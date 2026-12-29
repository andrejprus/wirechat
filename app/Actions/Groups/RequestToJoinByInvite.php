<?php

namespace Wirechat\Wirechat\Actions\Groups;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Asks to join a group whose admins approve new members, through an invite link.
 * The caller checks the link, the person and the password first.
 */
class RequestToJoinByInvite
{
    /**
     * @param  Closure(): void  $ensurePassword  Refuses if the password changed since it was checked.
     */
    public function handle(Conversation $conversation, Group $group, Model|Authenticatable $user, Invite $invite, Closure $ensurePassword): void
    {
        WriteTransaction::run($conversation, function () use ($group, $user, $invite, $ensurePassword): void {
            $ensurePassword();
            $group->requestToJoin($user, $invite);
        });
    }
}
