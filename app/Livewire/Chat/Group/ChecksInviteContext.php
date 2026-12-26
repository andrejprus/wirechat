<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Wirechat\Wirechat\Models\Invite;

trait ChecksInviteContext
{
    /** A locked model id does not lock the panel or group it belongs to. */
    private function checkInviteContext(?Invite $invite): void
    {
        abort_unless(
            $invite && $this->group && $this->conversation
            && $invite->panel_id === $this->panel()->getId()
            && $invite->inviteable_type === $this->group->getMorphClass()
            && (string) $invite->inviteable_id === (string) $this->group->getKey()
            && (string) $this->group->conversation_id === (string) $this->conversation->getKey(),
            404,
            __('wirechat::errors.link_not_found')
        );
    }
}
