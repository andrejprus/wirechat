<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\AccountRequestStatus;
use App\Moderation\ApprovalKind;
use App\Moderation\Journal;
use App\Moderation\RecipientLocale;
use App\Moderation\Removal;
use App\Moderation\RemovalNotice;
use App\Moderation\RemovalVariant;
use App\Moderation\Restriction;
use App\Moderation\Restrictions;
use App\Moderation\RestrictionType;
use App\Services\Account\ProfilePhoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Services\MembershipMessages;
use Wirechat\Wirechat\Services\SecretChats;

/**
 * Deactivation, anonymisation and deletion of an account. The last two wait in
 * the bin and can be called off until they are carried out.
 */
class AccountRemoval
{
    public const array VARIANTS = [RemovalVariant::Deactivate->value, RemovalVariant::Anonymise->value, RemovalVariant::Delete->value];

    public function __construct(private readonly Restrictions $restrictions, private readonly Journal $journal) {}

    /** @return array{chats: int, groups: int, owned: int, messages: int, files: int, bytes: int} */
    public function preview(User $user): array
    {
        $members = $this->memberships($user)->scopes(['staying'])->with('conversation')->get();
        $groups = $members->filter(static fn (Participant $member): bool => $member->conversation->type === ConversationType::GROUP);
        $messages = $this->messages($user);
        $files = Wirechat::attachmentModelClass()::query()
            ->where('attachable_type', Wirechat::messageModel()->getMorphClass())
            ->whereIn('attachable_id', (clone $messages)->select(Wirechat::messageModel()->getQualifiedKeyName()));

        return [
            'chats' => $members->count() - $groups->count(),
            'groups' => $groups->count(),
            'owned' => $groups->filter(static fn (Participant $member): bool => $member->role === ParticipantRole::OWNER)->count(),
            'messages' => (clone $messages)->notMembership()->count(),
            'files' => (clone $files)->count(),
            'bytes' => (int) $files->sum(DB::raw("json_extract(meta, '$.size')")),
        ];
    }

    /**
     * The account is shut at once. Deactivation stays until restored; the other
     * two are carried out after Removal::DAYS days, or earlier on request.
     *
     * @param  array{transfer_to: int|null, delete_messages: bool, delete_files: bool}  $options
     */
    public function start(User $administrator, User $user, string $variant, string $reason, ?string $comment, array $options, bool $notify): Removal
    {
        $kind = RemovalVariant::tryFrom($variant);
        abort_if($kind === null, 422);
        abort_if(Gate::forUser($administrator)->denies('remove', $user), 403);
        abort_if(Removal::query()->scopes(['open'])->scopes(['ofKind' => ['user']])->where('subject_id', $user->getKey())->exists(), 409);

        app(Approvals::class)->hold($administrator, ApprovalKind::AccountRemove->value, 'users.remove', $user->name.' <'.$user->email.'>: '.$variant,
            ['user' => $user->getKey(), 'variant' => $variant, 'reason' => $reason, 'comment' => $comment, 'options' => $options, 'notify' => $notify]);

        // Full deletion leaves nothing behind.
        if ($kind->removesEverything()) {
            $options['delete_messages'] = $options['delete_files'] = true;
        }

        $removal = DB::transaction(function () use ($administrator, $user, $variant, $kind, $reason, $comment, $options): Removal {
            $previous = $user->blockingRestriction();
            $case = $this->restrictions->restrict($administrator, $user, [
                'type' => RestrictionType::Permanent->value, 'reason_code' => $reason, 'comment' => $comment, 'appealable' => false,
            ], approved: true);
            $removal = Removal::query()->create([
                'kind' => 'user',
                'subject_id' => $user->getKey(),
                'label' => Str::limit($user->name.' <'.$user->email.'>', 500, ''),
                'variant' => $variant,
                'reason_code' => $reason,
                'comment' => $comment,
                'options' => $options + ['case' => $case->getKey(), 'previous_case' => $previous?->getKey()],
                'created_by' => $administrator->getKey(),
                'purge_at' => $kind->isPurged() ? now()->addDays(Removal::DAYS) : null,
            ]);

            if (! $kind->isPurged() && $options['transfer_to'] !== null) {
                $this->transferGroups($user, $options['transfer_to']);
            }

            $this->journal->record($administrator, 'account_'.$variant, $user, null, ['removal' => $removal->getKey()], $reason);

            return $removal;
        });

        if ($notify) {
            RecipientLocale::send($user, new RemovalNotice($removal));
        }

        return $removal;
    }

    public function restore(User $administrator, Removal $removal): void
    {
        abort_unless($removal->kind === 'user' && $removal->restored_at === null && $removal->purged_at === null, 409);
        $user = User::query()->findOrFail($removal->subject_id);

        DB::transaction(function () use ($administrator, $removal, $user): void {
            $this->restrictions->lift($administrator, $user, (int) ($removal->options['case'] ?? 0), null);

            // A block that was in force before the removal is in force again.
            if ($previous = $removal->options['previous_case'] ?? null) {
                Restriction::query()->whereKey($previous)
                    ->scopes(['inForce'])
                    ->update(['lifted_at' => null, 'lifted_by' => null, 'lift_reason' => null]);
            }

            $removal->update(['restored_at' => now(), 'restored_by' => $administrator->getKey()]);
            $this->journal->record($administrator, 'account_restored', $user, null, ['removal' => $removal->getKey()]);
        });
    }

    /** Irreversible. Only what is in the bin and marked for it can get here. */
    public function purge(Removal $removal, ?User $administrator = null, ?string $reason = null, ?string $comment = null): void
    {
        $kind = RemovalVariant::tryFrom($removal->variant);

        if ($removal->kind !== 'user' || $kind?->isPurged() === false || $removal->restored_at !== null || $removal->purged_at !== null) {
            return;
        }

        $user = User::query()->find($removal->subject_id);
        $options = $removal->options ?? [];

        // An administrator's account is never removed, however it got into the bin.
        abort_if($user?->isStaff() === true, 403);

        DB::transaction(function () use ($removal, $kind, $administrator, $user, $options, $reason, $comment): void {
            if ($user !== null) {
                $this->transferGroups($user, $options['transfer_to'] ?? null);
                $this->removeMessages($user, (bool) ($options['delete_messages'] ?? false), (bool) ($options['delete_files'] ?? false));
                $this->forgetPersonalData($user);
                $kind?->removesEverything() ? $this->delete($user) : $this->anonymise($user);
            }

            $removal->update(['purged_at' => now(), 'purged_by' => $administrator?->getKey(), 'label' => '#'.$removal->subject_id]);

            if ($administrator !== null) {
                $this->journal->record($administrator, 'account_purged', null, null, array_filter(['account' => $removal->subject_id, 'variant' => $removal->variant, 'comment' => $comment]), $reason);
            }
        });
    }

    /** @return Builder<Participant> Every membership, ended ones included. */
    private function memberships(User $user): Builder
    {
        return Wirechat::participantModelClass()::query()->withoutGlobalScopes()
            ->where('participantable_type', $user->getMorphClass())->where('participantable_id', $user->getKey());
    }

    /** @return Builder<Message> */
    private function messages(User $user): Builder
    {
        return Wirechat::messageModelClass()::query()->withoutGlobalScopes()
            ->whereIn('participant_id', $this->memberships($user)->select('id'));
    }

    /** To the chosen account, else to the longest serving administrator or member. */
    private function transferGroups(User $user, ?int $to): void
    {
        $successor = $to === null ? null : User::query()->find($to);
        $owned = $this->memberships($user)->where('role', ParticipantRole::OWNER)->with('conversation.group')->get();

        foreach ($owned as $membership) {
            if ($membership->conversation->type !== ConversationType::GROUP) {
                continue;
            }

            $others = static fn () => Wirechat::participantModelClass()::query()
                ->where('conversation_id', $membership->conversation_id)->whereKeyNot($membership->getKey())->oldest('id');
            $heir = null;
            $ages = app(AgeRestrictions::class);
            $group = $membership->conversation->group;
            // Whoever owns a group has to meet its minimum age.
            $eligible = static function (Participant $candidate) use ($ages, $group): bool {
                $account = $candidate->getRelationValue('participantable');

                return $account === null || $ages->admits($group, $account);
            };

            if ($successor !== null && ! $successor->is($user) && ($group === null || $ages->admits($group, $successor))) {
                $heir = Wirechat::participantModelClass()::query()->withoutGlobalScopes()
                    ->where('conversation_id', $membership->conversation_id)
                    ->where('participantable_type', $successor->getMorphClass())->where('participantable_id', $successor->getKey())
                    ->first();

                // Whoever is not a member now enters only where their country is open.
                $enters = ($heir !== null && $heir->exited_at === null && ! $heir->isRemovedByAdmin())
                    || app(CountryRestrictions::class)->admits($membership->conversation->group, $successor);

                $arrives = $enters && ($heir === null || $heir->exited_at !== null || $heir->isRemovedByAdmin());

                if (! $enters) {
                    $heir = null;
                } elseif ($heir === null) {
                    $heir = $membership->conversation->participants()->create([
                        'participantable_id' => $successor->getKey(),
                        'participantable_type' => $successor->getMorphClass(),
                        'role' => ParticipantRole::PARTICIPANT,
                    ]);
                } else {
                    $heir->actions()->membershipEnding()->delete();
                    $heir->forceFill(['exited_at' => null]);
                }

                if ($arrives) {
                    app(MembershipMessages::class)->record($membership->conversation, $heir, 'added');
                }
            }

            $heir ??= $others()->where('role', ParticipantRole::ADMIN)->get()->first($eligible) ?? $others()->get()->first($eligible);

            if ($heir !== null) {
                $membership->forceFill(['role' => ParticipantRole::PARTICIPANT])->save();
                $heir->forceFill(['role' => ParticipantRole::OWNER])->save();
                app(MembershipMessages::class)->record($membership->conversation, $heir, 'owner');
            }
        }
    }

    private function removeMessages(User $user, bool $messages, bool $files): void
    {
        if (! $messages && ! $files) {
            return;
        }

        // A message goes with its files: one without the other cannot be shown.
        $this->messages($user)->when(! $messages, static fn (Builder $query) => $query->whereHas('attachment'))
            ->lazyById(200)->each(static fn ($message) => $message->forceDelete());
    }

    private function forgetPersonalData(User $user): void
    {
        $id = $user->getKey();
        $type = $user->getMorphClass();
        $connection = $user->getConnection();
        $delete = static function (string $table, string $column, ?string $typeColumn = null) use ($connection, $id, $type): void {
            if (Schema::hasTable($table)) {
                $connection->table($table)->where($column, $id)->when($typeColumn, static fn ($query) => $query->where($typeColumn, $type))->delete();
            }
        };

        // The members of the lists go with them.
        foreach (['presences', 'privacy_rules', 'privacy_exceptions', 'contact_lists', 'statuses', 'status_choices', 'settings'] as $table) {
            $delete(Wirechat::formatTableName($table), 'owner_id', 'owner_type');
        }

        foreach (['presence_exceptions', 'privacy_exceptions', 'contact_list_members'] as $table) {
            $delete(Wirechat::formatTableName($table), 'peer_id', 'peer_type');
        }

        $delete(Wirechat::formatTableName('message_requests'), 'sender_id', 'sender_type');
        $delete(Wirechat::formatTableName('message_requests'), 'recipient_id', 'recipient_type');
        $delete(Wirechat::formatTableName('join_requests'), 'requester_id', 'requester_type');

        Wirechat::inviteModelClass()::query()->withoutGlobalScopes()->where('created_by_id', $id)->where('created_by_type', $type)
            ->scopes(['unrevoked'])->toBase()->update(['revoked_at' => now()]);

        app(SecretChats::class)->forget($user);

        foreach (['sign_ins', 'admin_notes', 'sessions', 'user_sessions', 'two_factor', 'role_user', 'trusted_devices', 'sign_in_alerts', 'sign_in_baseline', 'sign_in_locks', 'account_discovery'] as $table) {
            $delete($table, 'user_id');
        }

        $connection->table('password_reset_tokens')->where('email', $user->email)->delete();
        AccountRequest::query()->where('user_id', $id)->scopes(['pending'])->update(['status' => AccountRequestStatus::Done->value, 'handled_at' => now()]);

        if ($path = ProfilePhoto::path($user)) {
            $connection->afterCommit(static fn () => ProfilePhoto::delete($path));
        }

        $user->profile()->first()?->delete();
    }

    /** The row stays, so that messages keep an author. */
    private function anonymise(User $user): void
    {
        $user->forceFill([
            'name' => __('account::removal.deleted_name', locale: 'en'),
            // Not guessable, so that nobody can have registered it beforehand.
            'email' => 'deleted-'.$user->getKey().'-'.Str::lower(Str::random(16)).'@deleted.invalid',
            'password' => Str::random(60),
            'remember_token' => Str::random(60),
            'email_verified_at' => null,
            'avatar_url' => null,
            'last_locale' => null,
        ])->save();
    }

    private function delete(User $user): void
    {
        foreach ($this->memberships($user)->with('conversation')->get() as $membership) {
            // A private chat has no meaning with one side missing.
            if ($membership->conversation->type === ConversationType::GROUP) {
                $membership->forceDelete();
            } else {
                $membership->conversation->delete();
            }
        }

        $user->delete();
    }
}
