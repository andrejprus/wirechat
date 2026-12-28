<?php

namespace App\Services\Admin;

use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\DeleteConversationJob;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Support\LiveUpdates;

class GroupRemoval
{
    public function __construct(private readonly LiveUpdates $updates) {}

    /**
     * The package's own deletion, run at once: messages, files, members, invite
     * links and join requests go with the conversation.
     */
    public function delete(Group $group): void
    {
        $conversation = $group->conversation;

        abort_if($conversation === null, 404);

        // Gathered while the members still exist, sent after the response.
        $this->updates->conversation($conversation, $conversation->getKey(), 'deleted');

        foreach ($conversation->participants()->get() as $participant) {
            $this->updates->participant($conversation, $participant->participantable_type, $participant->participantable_id, $conversation->getKey(), 'membership');
        }

        DeleteConversationJob::dispatchSync($conversation, Wirechat::getDefaultPanel()->getId());
    }
}
