<?php

namespace Wirechat\Wirechat\Actions\Groups;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Events\MemberJoinedByInvite;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Lets a person into a group through an invite link and counts the use. The
 * caller checks the person and the password first.
 */
class JoinByInvite
{
    /**
     * @param  Closure(): void  $ensurePassword  Refuses if the password changed since it was checked.
     * @param  Closure(Invite): void  $takeLink  Given the link as read under the lock; refuses one of another panel, group or token.
     * @return bool False when the link no longer works.
     */
    public function handle(Conversation $conversation, Group $group, Model|Authenticatable $user, Invite $link, Closure $ensurePassword, Closure $takeLink): bool
    {
        return WriteTransaction::run($conversation, function () use ($conversation, $group, $user, $link, $ensurePassword, $takeLink): bool {
            $ensurePassword();

            // Locked so that two people cannot take the last use of a link.
            $invite = $link->newQuery()->whereKey($link->getKey())->useWritePdo()->first();

            if (! $invite?->isActive()) {
                return false;
            }

            $takeLink($invite);
            $hadPendingJoinRequest = $group->hasPendingJoinRequest($user);

            if ($hadPendingJoinRequest) {
                $group->requestToJoin($user, $invite);
            }

            MemberJoinedByInvite::dispatch($conversation->join($user), $invite);

            if (! $hadPendingJoinRequest) {
                $invite->markUsed();
            }

            return true;
        });
    }
}
