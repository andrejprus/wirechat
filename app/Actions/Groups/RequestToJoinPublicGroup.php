<?php

namespace Wirechat\Wirechat\Actions\Groups;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Asks to join a public group whose admins approve new members, without an
 * invite link. The caller checks the person and the password first.
 */
class RequestToJoinPublicGroup
{
    /**
     * @param  Closure(): void  $ensurePassword  Refuses if the password changed since it was checked.
     * @param  Closure(): ?Group  $stillOpen  Reads the group again under the lock; null once it takes nobody this way.
     * @return bool False when the group is no longer open to this person.
     */
    public function handle(Conversation $conversation, Model|Authenticatable $user, Closure $ensurePassword, Closure $stillOpen): bool
    {
        return WriteTransaction::run($conversation, function () use ($user, $ensurePassword, $stillOpen): bool {
            $ensurePassword();
            $group = $stillOpen();
            $group?->requestToJoin($user);

            return $group !== null;
        });
    }
}
