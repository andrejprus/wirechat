<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Panel;

trait ChecksInviteContext
{
    /** A locked model id does not lock the panel or group it belongs to. */
    private function checkInviteContext(?Invite $invite): void
    {
        self::assertInviteContext($this->panel(), $this->conversation, $this->group, $invite);
    }

    private static function assertInviteContext(Panel $panel, ?Conversation $conversation, ?Group $group, ?Invite $invite): void
    {
        abort_unless(
            $invite && $group && $conversation
            && $invite->panel_id === $panel->getId()
            && $invite->inviteable_type === $group->getMorphClass()
            && (string) $invite->inviteable_id === (string) $group->getKey()
            && (string) $group->conversation_id === (string) $conversation->getKey(),
            404,
            __('wirechat::errors.link_not_found')
        );
    }
}
