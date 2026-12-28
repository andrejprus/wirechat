<?php

namespace Wirechat\Wirechat\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Participant;

/**
 * Somebody joined a group themselves through an invite link. Not broadcast: a
 * host listens to it, for example to remember who shared the link.
 */
class MemberJoinedByInvite
{
    use Dispatchable;

    public function __construct(public readonly Participant $participant, public readonly Invite $invite) {}
}
