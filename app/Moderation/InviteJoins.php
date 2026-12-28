<?php

namespace App\Moderation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Enums\JoinRequestStatus;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\JoinRequest;
use Wirechat\Wirechat\Models\Participant;

/** Remembers whose invite link a member came in through. */
class InviteJoins
{
    public static function available(): bool
    {
        return once(static fn (): bool => Schema::hasTable('group_member_invites'));
    }

    public static function record(Participant $member, Invite $invite): void
    {
        if (self::available()) {
            DB::table('group_member_invites')->updateOrInsert(['participant_id' => $member->getKey()], [
                'invite_id' => $invite->getKey(), 'invited_by_type' => $invite->created_by_type,
                'invited_by_id' => $invite->created_by_id, 'created_at' => now(),
            ]);
        }
    }

    public static function forget(Participant $member): void
    {
        if (self::available()) {
            DB::table('group_member_invites')->where('participant_id', $member->getKey())->delete();
        }
    }

    /** A request made through a link was accepted: the membership exists once stored. */
    public static function approved(JoinRequest $request): void
    {
        if (! $request->wasChanged('status') || $request->status !== JoinRequestStatus::ACCEPTED || $request->invite_id === null) {
            return;
        }

        DB::afterCommit(static function () use ($request): void {
            $invite = $request->invite;
            $group = Wirechat::groupModelClass()::query()->find($request->joinable_id);

            if (! $invite instanceof Invite || $group === null) {
                return;
            }

            $member = Wirechat::participantModelClass()::query()->withoutGlobalScopes()->where('conversation_id', $group->conversation_id)
                ->where('participantable_type', $request->requester_type)->where('participantable_id', $request->requester_id)->first();

            if ($member instanceof Participant) {
                self::record($member, $invite);
            }
        });
    }
}
