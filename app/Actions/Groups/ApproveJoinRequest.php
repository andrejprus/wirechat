<?php

namespace Wirechat\Wirechat\Actions\Groups;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\JoinRequest;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Lets the person behind a pending request into the group. A request without an
 * account is dismissed. The caller authorizes the reviewer first.
 */
class ApproveJoinRequest
{
    /**
     * @param  Closure(int|string): JoinRequest  $lock  Reads the request again under the lock and aborts if it is no longer pending.
     */
    public function handle(Conversation $conversation, Group $group, JoinRequest $request, Model|Authenticatable $reviewedBy, Closure $lock): void
    {
        $requester = $request->requester;

        WriteTransaction::run($conversation, function () use ($conversation, $group, $request, $requester, $reviewedBy, $lock): void {
            $pending = $lock($request->getKey());

            if (! $requester instanceof Model) {
                $pending->dismiss($reviewedBy);

                return;
            }

            $conversation->unsetRelation('participants');

            if ($requester->belongsToConversation($conversation)) {
                $group->acceptPendingJoinRequest($requester, $reviewedBy);

                return;
            }

            // A request made through a link dies with the link.
            if ($pending->invite_id !== null) {
                $invite = $group->inviteLinks()->whereKey($pending->invite_id)->useWritePdo()->first();

                abort_unless((bool) $invite?->isActive(), 410, __('wirechat::chat.group.join.requests.messages.invite_inactive'));
            }

            $conversation->join($requester, $reviewedBy);
        });
    }
}
