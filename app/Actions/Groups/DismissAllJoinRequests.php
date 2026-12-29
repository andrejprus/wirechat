<?php

namespace Wirechat\Wirechat\Actions\Groups;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\JoinRequestStatus;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\WriteTransaction;

/** Turns down every pending request of a group. The caller authorizes the reviewer first. */
class DismissAllJoinRequests
{
    /** @return int How many were still pending and are dismissed now. */
    public function handle(Conversation $conversation, Group $group, Model|Authenticatable $reviewedBy): int
    {
        return WriteTransaction::run($conversation, function () use ($conversation, $group, $reviewedBy): int {
            $requesters = $group->pendingJoinRequests()->get(['id', 'requester_type', 'requester_id']);

            $count = $group->pendingJoinRequests()->update([
                'status' => JoinRequestStatus::DISMISSED,
                'reviewed_by_id' => $reviewedBy->getKey(),
                'reviewed_by_type' => $reviewedBy->getMorphClass(),
                'reviewed_at' => now(),
            ]);

            // A bulk update fires no model events.
            foreach ($requesters as $request) {
                app(LiveUpdates::class)->joinRequest($request, $conversation->getKey(), (string) $request->requester_type, $request->requester_id);
            }

            return $count;
        });
    }
}
