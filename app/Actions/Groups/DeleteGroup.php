<?php

namespace Wirechat\Wirechat\Actions\Groups;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Jobs\DeleteConversationJob;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Support\LiveUpdates;

/**
 * Deletes a group that has no other members: hides it from the one deleting at
 * once and leaves the rows and files to DeleteConversationJob. The caller
 * authorizes the deletion first.
 */
class DeleteGroup
{
    /**
     * @param  Model|Authenticatable  $user  A member of the group.
     * @param  string|null  $panel  The id of the panel whose queue runs the deletion.
     * @param  (Closure(): void)|null  $deleting  Runs once nothing can refuse any more, before the first write.
     */
    public function handle(Model|Authenticatable $user, Conversation $conversation, ?string $panel = null, ?Closure $deleting = null): void
    {
        // Ensure all participants are removed before deleting the group
        $hasOtherMembers = $conversation->participants()
            ->withoutParticipantable($user)
            ->exceptOwners()
            ->exists();

        abort_if($hasOtherMembers, 403, __('wirechat::errors.remove_members_first'));

        if ($deleting !== null) {
            $deleting();
        }

        // Soft Delete conversation
        $conversation->deleteFor($user);

        // Other tabs must not keep a working composer until the job has run.
        $owner = $conversation->participant($user);
        app(LiveUpdates::class)->conversation($conversation, $conversation->id, 'deleted');
        app(LiveUpdates::class)->participant($conversation, $owner->participantable_type, $owner->participantable_id, $conversation->id, 'membership');

        // Dispatch job to delete conversation in backgroud
        // This is done to not hold up page for user incase of long running prcoess and to also give time for widget to settle avoiding 404 livewire hydrate errors
        DeleteConversationJob::dispatch($conversation, $panel);
    }
}
