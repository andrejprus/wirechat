<?php

namespace Wirechat\Wirechat\Actions\Groups;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\JoinRequest;
use Wirechat\Wirechat\Support\WriteTransaction;

/** Turns down a pending request to join a group. The caller authorizes the reviewer first. */
class DismissJoinRequest
{
    /**
     * @param  Closure(int|string): JoinRequest  $lock  Reads the request again under the lock and aborts if it is no longer pending.
     */
    public function handle(Conversation $conversation, Group $group, JoinRequest $request, Model|Authenticatable $reviewedBy, Closure $lock): void
    {
        WriteTransaction::run($conversation, function () use ($group, $request, $reviewedBy, $lock): void {
            $pending = $lock($request->getKey());

            if ($request->requester instanceof Model) {
                $group->dismissPendingJoinRequest($request->requester, $reviewedBy);
            } else {
                $pending->dismiss($reviewedBy);
            }
        });
    }
}
