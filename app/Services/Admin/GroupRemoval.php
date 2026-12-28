<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\Journal;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\DeleteConversationJob;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Support\LiveUpdates;

class GroupRemoval
{
    public function __construct(private readonly LiveUpdates $updates, private readonly Journal $journal) {}

    /**
     * The package's own deletion, run at once: messages, files, members, invite
     * links and join requests go with the conversation.
     */
    public function delete(User $administrator, Group $group): void
    {
        $conversation = $group->conversation;

        abort_if($conversation === null, 404);

        // Gathered while the members still exist, sent after the response.
        $this->updates->conversation($conversation, $conversation->getKey(), 'deleted');

        foreach ($conversation->participants()->get() as $participant) {
            $this->updates->participant($conversation, $participant->participantable_type, $participant->participantable_id, $conversation->getKey(), 'membership');
        }

        DB::transaction(function () use ($administrator, $group, $conversation): void {
            $this->journal->record($administrator, 'group_deleted', $group, ['members' => $conversation->participants()->count()]);
            DeleteConversationJob::dispatchSync($conversation, Wirechat::getDefaultPanel()->getId());
        });
    }
}
