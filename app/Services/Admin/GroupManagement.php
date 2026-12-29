<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\GroupNotice;
use App\Moderation\GroupSettings;
use App\Moderation\Journal;
use App\Moderation\MemberChange;
use App\Moderation\RecipientLocale;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Enums\GroupPermission;
use Wirechat\Wirechat\Enums\GroupType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Events\ConversationAccessRevoked;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\JoinRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Services\GroupOwnership;
use Wirechat\Wirechat\Support\LiveUpdates;

/** Everything an administrator does to a group short of closing or removing it. */
class GroupManagement
{
    /** In the order the group card shows them, which is not the order of the enum. */
    public const array RIGHTS = [GroupPermission::SEND_MESSAGES->value, GroupPermission::ADD_OTHERS->value, GroupPermission::EDIT_GROUP_INFO->value,
        GroupPermission::INVITE_VIA_LINK->value, GroupPermission::APPROVE_NEW_MEMBERS->value];

    public const array LIFETIMES = [0, 86400, 604800, 2592000, 7776000];

    public function __construct(private readonly Journal $journal) {}

    public function create(User $administrator, User $owner, string $name, string $type): Group
    {
        return DB::transaction(function () use ($administrator, $owner, $name, $type): Group {
            $group = $owner->createGroup($name)->group()->firstOrFail();
            $group->forceFill(['type' => GroupType::from($type)])->save();
            $this->journal->record($administrator, 'group_created', $group, null, ['owner' => $owner->getKey(), 'type' => $type]);

            return $group;
        });
    }

    /**
     * @param  array{name: string, description: ?string, type: string}  $fields
     * @param  array<string, bool>  $rights
     * @param  array<string, mixed>  $settings
     */
    public function update(User $administrator, Group $group, array $fields, array $rights, array $settings, int $lifetime, ?UploadedFile $photo): void
    {
        DB::transaction(function () use ($administrator, $group, $fields, $rights, $settings, $lifetime, $photo): void {
            $group->forceFill(['name' => $fields['name'], 'description' => $fields['description'], 'type' => GroupType::from($fields['type'])]
                + array_intersect_key($rights, array_flip(self::RIGHTS)));
            $changed = array_keys($group->getDirty());
            $group->save();

            $stored = GroupSettings::of($group);
            $stored->fill($settings);
            $changed = array_merge($changed, array_values(array_diff(array_keys($stored->getDirty()), ['group_id', 'conversation_id', 'updated_at'])));
            $stored->save();

            // What members see travels with the group itself, so the chat needs no query for it.
            $meta = array_diff_key($group->meta ?? [], ['announcement' => 1, 'verified' => 1])
                + array_filter(['announcement' => $stored->announcement, 'verified' => $stored->verified]);
            $group->forceFill(['meta' => $meta === [] ? null : $meta])->save();

            $conversation = $group->conversation;

            if ($lifetime !== (int) $conversation->disappearing_duration) {
                $lifetime === 0 ? $conversation->turnOffDisappearing() : $conversation->turnOnDisappearing($lifetime);
                $changed[] = 'message_lifetime';
            }

            if ($photo !== null) {
                $old = $group->cover;
                $group->storeCoverPhoto($photo);
                $old?->delete();
                $changed[] = 'photo';
            }

            if ($changed !== []) {
                $this->journal->record($administrator, 'group_edited', $group, null, ['fields' => $changed]);
            }
        });
    }

    /** The group goes back to having no picture. Its file leaves the disk with it. */
    public function removePhoto(User $administrator, Group $group): void
    {
        $cover = $group->cover;
        abort_if($cover === null, 404);

        DB::transaction(function () use ($administrator, $group, $cover): void {
            // The entry first: a file that is gone does not come back with a rollback.
            $this->journal->record($administrator, 'group_edited', $group, null, ['fields' => ['photo']]);
            $cover->delete();
        });

        $group->unsetRelation('cover');
    }

    public function add(User $administrator, Group $group, User $user): void
    {
        DB::transaction(function () use ($administrator, $group, $user): void {
            $group->conversation->addParticipant($user, undoAdminRemovalAction: true);
            $this->journal->record($administrator, 'member_added', $group, null, ['account' => $user->getKey()]);
        });
    }

    /** Takes a removal back: what was there returns, also to a group that holds more than its limit. */
    public function restoreMember(User $administrator, Group $group, User $user, int $heldBefore = 0): void
    {
        DB::transaction(function () use ($administrator, $group, $user, $heldBefore): void {
            $group->conversation->restoreRemovedParticipant($user, $heldBefore);
            $this->journal->record($administrator, 'member_added', $group, null, ['account' => $user->getKey()]);
        });
    }

    /** A change to the membership itself; limits on writing have methods of their own. */
    public function member(User $administrator, Group $group, Participant $member, MemberChange $change, ?string $reason = null): void
    {
        abort_if($member->conversation_id !== $group->conversation_id, 404);
        abort_if($change->isRefusedForOwner() && $member->role === ParticipantRole::OWNER, 422, __('account::groups.manage.owner_first'));
        abort_unless($change === MemberChange::Unban ? $member->isBannedByAdmin() : $this->isCurrent($member), 409);

        abort_if($change === MemberChange::Owner && ! $this->meetsAge($group, $member), 422,
            __('wirechat::age.owner_refused', ['member' => data_get($member->getRelationValue('participantable'), 'wirechat_name', __('wirechat::chat.labels.user'))]));

        // Removing makes an admin a plain member: noted, so that taking it back can restore it.
        $role = $member->role;

        DB::transaction(function () use ($administrator, $group, $member, $change, $reason, $role): void {
            // And how many members there were: taking it back restores no more than that.
            $before = $change === MemberChange::Remove ? ['role' => $role->value, 'members' => $group->conversation->participants()->count()] : null;
            match ($change) {
                MemberChange::Remove => $this->exclude($group, $member, Actions::REMOVED_BY_ADMIN),
                MemberChange::Ban => $this->ban($group, $member),
                MemberChange::Unban => $member->liftBanByAdmin(),
                MemberChange::Promote => $member->forceFill(['role' => ParticipantRole::ADMIN])->save(),
                MemberChange::Demote => $member->forceFill(['role' => ParticipantRole::PARTICIPANT])->save(),
                MemberChange::Owner => $this->handOver($group, $member),
                default => abort(422),
            };
            $this->journal->record($administrator, $change->journalAction(), $group, $before, ['member' => $member->getKey(), 'account' => $member->participantable_id], $reason);
        });
    }

    public function isCurrent(Participant $member): bool
    {
        return $member->exited_at === null && ! $member->isRemovedByAdmin() && ! $member->isBannedByAdmin();
    }

    public function readOnly(User $administrator, Group $group, User $user, ?Carbon $until): void
    {
        // A limit that was already there is noted: taking this one back would not restore it.
        $earlier = DB::table('group_member_limits')->where('conversation_id', $group->conversation_id)->where('user_id', $user->getKey())->first();
        DB::table('group_member_limits')->updateOrInsert(['conversation_id' => $group->conversation_id, 'user_id' => $user->getKey()],
            ['ends_at' => $until?->toDateTimeString(), 'created_by' => $administrator->getKey(), 'created_at' => now()]);
        $this->journal->record($administrator, 'member_read_only', $group, $earlier === null ? null : ['until' => $earlier->ends_at], ['account' => $user->getKey(), 'until' => $until?->toIso8601String()]);
    }

    public function writeAgain(User $administrator, Group $group, User $user): void
    {
        DB::table('group_member_limits')->where('conversation_id', $group->conversation_id)->where('user_id', $user->getKey())->delete();
        $this->journal->record($administrator, 'member_writes_again', $group, null, ['account' => $user->getKey()]);
    }

    /** A group that already is as asked for gets no entry. Undo reads what was before. */
    public function setArchived(User $administrator, Group $group, bool $archived): void
    {
        $settings = GroupSettings::of($group);

        if ($settings->archived === $archived) {
            return;
        }

        $settings->archived = $archived;
        $settings->save();
        $this->journal->record($administrator, 'group_edited', $group, ['archived' => ! $archived], ['fields' => ['archived'], 'archived' => $archived]);
    }

    public function revokeInvite(User $administrator, Group $group, Invite $invite): void
    {
        $invite->revoke();
        $this->journal->record($administrator, 'invite_revoked', $group, null, ['invite' => $invite->getKey()]);
    }

    /** @param  Closure(User): void  $admit  refuses a requester whom the limits of the group keep out */
    public function approveRequest(User $administrator, Group $group, JoinRequest $request, Closure $admit): void
    {
        DB::transaction(function () use ($administrator, $group, $request, $admit): void {
            $requester = $request->requester;
            abort_unless($requester instanceof User, 404);
            $admit($requester);
            // Adding accepts the pending request.
            $group->conversation->addParticipant($requester, undoAdminRemovalAction: true, reviewedBy: $administrator);
            $this->journal->record($administrator, 'request_approve', $group, null, ['request' => $request->getKey()]);
        });
    }

    public function rejectRequest(User $administrator, Group $group, JoinRequest $request, ?string $reason): void
    {
        DB::transaction(function () use ($administrator, $group, $request, $reason): void {
            $request->forceFill(['data' => ($request->data ?? []) + ['rejected_reason' => $reason]]);
            $request->dismiss($administrator);
            $this->journal->record($administrator, 'request_reject', $group, null, ['request' => $request->getKey()]);
        });
    }

    /** A warning goes to the owner and the admins, an announcement to every member. */
    public function tell(User $administrator, Group $group, string $event, string $text): void
    {
        $members = $group->conversation->participants()->with('participantable')
            ->when($event === 'warning', static fn ($query) => $query->whereIn('role', [ParticipantRole::OWNER, ParticipantRole::ADMIN]))->get();

        foreach ($members as $member) {
            $account = $member->getRelationValue('participantable');

            if ($account instanceof User) {
                RecipientLocale::send($account, new GroupNotice($group, $event, null, $text));
            }
        }

        $this->journal->record($administrator, 'group_'.$event, $group, null, ['recipients' => $members->count()]);
    }

    /** Every group the account owns goes to its longest-standing admin, or else member. */
    public function reassignFrom(User $administrator, int $owner): void
    {
        $owned = Wirechat::participantModelClass()::query()->where('participantable_type', (new User)->getMorphClass())
            ->where('participantable_id', $owner)->where('role', ParticipantRole::OWNER)->with('conversation.group')->get();

        foreach ($owned as $membership) {
            $group = $membership->conversation->group;
            $others = fn () => $membership->conversation->participants()->whereKeyNot($membership->getKey())->oldest('id');
            $eligible = fn (Participant $candidate): bool => $this->meetsAge($group, $candidate);
            $next = $group === null ? null : ($others()->where('role', ParticipantRole::ADMIN)->get()->first($eligible) ?? $others()->get()->first($eligible));

            if ($next !== null) {
                DB::transaction(function () use ($administrator, $group, $next): void {
                    $this->handOver($group, $next);
                    $this->journal->record($administrator, 'member_owner', $group, null, ['member' => $next->getKey(), 'account' => $next->participantable_id]);
                });
            }
        }
    }

    /** How many members of the source the countries of the target keep out. */
    public function refusedByCountry(Group $source, Group $target): int
    {
        $restrictions = app(CountryRestrictions::class);
        $present = Wirechat::participantModelClass()::query()->withoutGlobalScopes()->where('conversation_id', $target->conversation_id)
            ->where('participantable_type', (new User)->getMorphClass())->pluck('participantable_id')->flip();

        return $source->conversation->participants()->with('participantable')->get()
            ->map(static fn (Participant $member): mixed => $member->getRelationValue('participantable'))
            ->filter(static fn (mixed $account): bool => $account instanceof User && ! $present->has($account->getKey())
                && ! $restrictions->admits($target, $account))
            ->count();
    }

    /** Whoever owns a group has to meet its minimum age. */
    private function meetsAge(Group $group, Participant $member): bool
    {
        $account = $member->getRelationValue('participantable');

        return $account === null || app(AgeRestrictions::class)->admits($group, $account);
    }

    /** How many members of the source the minimum age of the target keeps out. */
    public function refusedByAge(Group $source, Group $target): int
    {
        $restrictions = app(AgeRestrictions::class);

        if ($target->minimumAge() === null) {
            return 0;
        }

        $present = Wirechat::participantModelClass()::query()->withoutGlobalScopes()->where('conversation_id', $target->conversation_id)
            ->where('participantable_type', (new User)->getMorphClass())->pluck('participantable_id')->flip();
        $accounts = $source->conversation->participants()->with('participantable')->get()
            ->map(static fn (Participant $member): mixed => $member->getRelationValue('participantable'))
            ->filter(static fn (mixed $account): bool => $account instanceof User && ! $present->has($account->getKey()));
        $restrictions->preload($accounts);

        return $accounts->reject(static fn (User $account): bool => $restrictions->admits($target, $account))->count();
    }

    /** The members of the source join the target. The source then goes to the bin (GroupRemoval). */
    public function moveMembers(User $administrator, Group $source, Group $target): int
    {
        abort_if($source->is($target), 422);
        $moved = 0;

        DB::transaction(function () use ($administrator, $source, $target, &$moved): void {
            $present = Wirechat::participantModelClass()::query()->withoutGlobalScopes()->where('conversation_id', $target->conversation_id)
                ->where('participantable_type', (new User)->getMorphClass())->pluck('participantable_id')->flip();

            foreach ($source->conversation->participants()->with('participantable')->get() as $member) {
                $account = $member->getRelationValue('participantable');

                // Whoever left or was removed from the target is not brought back.
                if ($account instanceof User && ! $present->has($account->getKey())) {
                    $target->conversation->addParticipant($account);
                    $moved++;
                }
            }

            $this->journal->record($administrator, 'group_merged', $source, null, ['into' => $target->getKey(), 'members' => $moved]);
        });

        return $moved;
    }

    /** Deletes the messages of a period, with their files. This cannot be undone. */
    public function clear(User $administrator, Group $group, Carbon $from, Carbon $to, string $reason, ?string $comment = null): int
    {
        $count = 0;
        $messages = Wirechat::messageModelClass()::query()->withoutGlobalScopes()
            ->where('conversation_id', $group->conversation_id)->whereBetween('created_at', [$from, $to]);

        foreach ($messages->lazyById(200) as $message) {
            // Also takes the attached file off the disk.
            $message->forceDelete();
            $count++;
        }

        $this->journal->record($administrator, 'group_cleared', $group, null, array_filter(['from' => $from->toDateString(), 'to' => $to->toDateString(), 'messages' => $count, 'comment' => $comment], static fn (mixed $value): bool => $value !== null), $reason);

        return $count;
    }

    /**
     * The same records the group's own removals write. The actor is a member of
     * the group, because the member lists of the chat expect one; the journal
     * keeps who really did it.
     */
    private function exclude(Group $group, Participant $member, Actions $type): void
    {
        $actor = $group->conversation->participants()->whereIn('role', [ParticipantRole::OWNER, ParticipantRole::ADMIN])
            ->whereKeyNot($member->getKey())->oldest('id')->first() ?? $member;

        if (! Wirechat::actionModelClass()::query()->where('actionable_type', $member->getMorphClass())->where('actionable_id', $member->getKey())->scopes(['ofType' => [$type]])->exists()) {
            Wirechat::actionModelClass()::create([
                'actionable_id' => $member->getKey(), 'actionable_type' => $member->getMorphClass(),
                'actor_id' => $actor->getKey(), 'actor_type' => $actor->getMorphClass(), 'type' => $type,
            ]);

            // Open sockets outlive the membership. A ban writes a removal first, so this is sent once.
            if ($type === Actions::REMOVED_BY_ADMIN) {
                ConversationAccessRevoked::for($member);
            }
        }

        $member->forceFill(['role' => ParticipantRole::PARTICIPANT])->save();
        $member->unsetRelation('actions');
        app(LiveUpdates::class)->membership($member);
    }

    private function ban(Group $group, Participant $member): void
    {
        $this->exclude($group, $member, Actions::REMOVED_BY_ADMIN);
        $this->exclude($group, $member, Actions::BANNED_BY_ADMIN);
    }

    private function handOver(Group $group, Participant $member): void
    {
        app(GroupOwnership::class)->handOver($group->conversation, $member);
    }
}
