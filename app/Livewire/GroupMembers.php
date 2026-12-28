<?php

namespace App\Livewire;

use App\Models\User;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Models\Participant;

/** The group member list of the application: a member can be reported from it. */
class GroupMembers extends Members
{
    protected function extraMemberActions(Participant $participant, bool $isAuth): array
    {
        if ($isAuth || ! $participant->getRelationValue('participantable') instanceof User || ! auth()->user() instanceof User) {
            return [];
        }

        return [['component' => 'app.report', 'arguments' => ['kind' => 'user', 'member' => (int) $participant->getKey()], 'label' => __('account::reports.report'), 'icon' => 'flag']];
    }
}
