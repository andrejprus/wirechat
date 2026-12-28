<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\WriteTransaction;

/** A group has one owner. This hands the group from one member to another. */
class GroupOwnership
{
    public function __construct(
        private readonly CountryRestrictions $countries,
        private readonly AgeRestrictions $ages,
        private readonly MembershipMessages $messages,
    ) {}

    /** Whether this member can be the owner: still in the group, and let in by its limits. */
    public function eligible(Conversation $conversation, Participant $member): bool
    {
        // Null when the account is gone, whatever the relation promises.
        $account = $member->getRelationValue('participantable');

        return $account instanceof Model
            && $member->exited_at === null && ! $member->isRemovedByAdmin() && ! $member->isBannedByAdmin()
            && $this->countries->admits($conversation->group, $account)
            && $this->ages->admits($conversation->group, $account);
    }

    /**
     * The owner hands the group to another member and stays on as an admin.
     * Everything is read again inside the transaction, so of two requests sent
     * at once only the first finds its sender still the owner.
     */
    public function transfer(Conversation $conversation, Model $actor, int|string $memberId): Participant
    {
        return WriteTransaction::run($conversation, function () use ($conversation, $actor, $memberId): Participant {
            $conversation->unsetRelation('group');
            $owner = $conversation->participants()->whereParticipantable($actor)->useWritePdo()->lockForUpdate()->first();

            abort_unless($owner instanceof Participant && Access::group($actor, 'transferOwnership', $conversation->group, $owner),
                403, __('wirechat::ownership.not_owner'));

            $member = $conversation->participants()->whereKey($memberId)->useWritePdo()->lockForUpdate()->first();

            abort_unless($member instanceof Participant && $member->isNot($owner) && $this->eligible($conversation, $member),
                422, __('wirechat::ownership.refused'));

            $this->handOver($conversation, $member, $owner);

            return $member;
        });
    }

    /**
     * Make this member the only owner and write it into the history. The caller
     * has decided that it may be done.
     */
    public function handOver(Conversation $conversation, Participant $member, ?Participant $by = null): void
    {
        WriteTransaction::run($conversation, function () use ($conversation, $member, $by): void {
            $others = $conversation->participants()->withoutGlobalScopes()
                ->where('role', ParticipantRole::OWNER)->whereKeyNot($member->getKey())->get();

            foreach ($others as $owner) {
                $owner->forceFill(['role' => ParticipantRole::ADMIN])->save();
            }

            if ($member->role === ParticipantRole::OWNER) {
                return;
            }

            $member->forceFill(['role' => ParticipantRole::OWNER])->save();
            $this->messages->record($conversation, $member, 'owner', $by);
        });
    }
}
