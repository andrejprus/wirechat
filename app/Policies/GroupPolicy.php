<?php

namespace Wirechat\Wirechat\Policies;

use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Participant;

/**
 * Permission rules for groups.
 *
 * Wirechat only consults these methods for members of the group. Rules about the
 * target of an action (the owner cannot be removed or exit, and so on) are
 * enforced by Wirechat and cannot be changed here.
 *
 * `$user` is left untyped so any participant model and guard can be used.
 * `$actorParticipant` is the user's participant record when the caller already has it.
 */
class GroupPolicy
{
    public function createGroups($user): bool
    {
        return (bool) $user->canCreateGroups();
    }

    /**
     * Change the group name, description and photo.
     */
    public function editGroupInfo($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isAdmin($user, $group, $actorParticipant) || $group->allowsMembersToEditGroupInfo();
    }

    public function addMembers($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isAdmin($user, $group, $actorParticipant) || $group->allowsMembersToAddOthers();
    }

    /**
     * Open and share the group's invite link.
     */
    public function inviteViaLink($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isAdmin($user, $group, $actorParticipant) || $group->allowsMembersToInviteOthersViaLink();
    }

    /**
     * Create, reset, list and revoke invite links.
     */
    public function manageInvites($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isAdmin($user, $group, $actorParticipant);
    }

    public function manageJoinRequests($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isAdmin($user, $group, $actorParticipant);
    }

    /**
     * Remove and ban members, lift bans, and view past and banned members.
     */
    public function manageMembers($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isAdmin($user, $group, $actorParticipant);
    }

    /**
     * Promote members to admin and dismiss admins.
     */
    public function manageAdmins($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isOwner($user, $group, $actorParticipant);
    }

    public function managePermissions($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isOwner($user, $group, $actorParticipant);
    }

    /**
     * Write the group's rules.
     */
    public function manageRules($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isAdmin($user, $group, $actorParticipant);
    }

    /**
     * Choose the countries the group is open to.
     */
    public function manageCountries($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isAdmin($user, $group, $actorParticipant);
    }

    /**
     * Set the minimum age. The owner only: they have to meet it, and nobody
     * else can set one that would shut the owner out.
     */
    public function manageAgeLimit($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isOwner($user, $group, $actorParticipant);
    }

    /**
     * Hand the group to another member.
     */
    public function transferOwnership($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isOwner($user, $group, $actorParticipant);
    }

    public function deleteGroup($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return $this->isOwner($user, $group, $actorParticipant);
    }

    protected function isAdmin($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return (bool) ($actorParticipant ?? $group->conversation?->participant($user))?->isAdmin();
    }

    protected function isOwner($user, Group $group, ?Participant $actorParticipant = null): bool
    {
        return (bool) ($actorParticipant ?? $group->conversation?->participant($user))?->isOwner();
    }
}
