<?php

namespace App\Moderation;

use App\Admin\SessionRegistry;
use App\Models\User;
use App\Services\Admin\Approvals;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Events\ConversationAccessRevoked;
use Wirechat\Wirechat\Models\Group;

class Restrictions
{
    public function __construct(private readonly Journal $journal) {}

    /**
     * Replaces the live cases of the same kind. Administrators, the one acting
     * included, cannot be restricted.
     *
     * @param  array<string, mixed>  $case  the columns the administrator decides
     * @param  list<array{kind: string, value: string}>  $bans  what may not register while the case lasts
     * @param  bool  $approved  the action this is part of asked for the second approval itself
     */
    public function restrict(User $administrator, User|Group $subject, array $case, bool $notify = false, array $bans = [], bool $approved = false, ?int $banDays = null, bool $endSessions = false): Restriction
    {
        abort_if($subject instanceof User && ($subject->is($administrator) || $subject->isStaff()), 403);

        if ($case['type'] === RestrictionType::Permanent->value && ! $approved) {
            app(Approvals::class)->hold($administrator, ApprovalKind::Restrict->value, 'users.restrict', (string) $subject->getAttribute('name').': permanent',
                ['type' => $subject instanceof User ? 'user' : 'group', 'subject' => $subject->getKey(), 'notify' => $notify, 'bans' => $bans,
                    'banDays' => $banDays, 'endSessions' => $endSessions,
                    'case' => ['starts_at' => ($case['starts_at'] ?? null)?->toIso8601String()] + $case]);
        }

        $restriction = DB::transaction(function () use ($administrator, $subject, $case, $bans, $banDays): Restriction {
            $replaced = $this->unfinished($subject)->whereIn('type', Restriction::replacedBy($case['type']))->latest('id')->first();
            $starts = $case['starts_at'] ?? now();

            if ($starts->isFuture()) {
                $same = fn (): Builder => $this->unfinished($subject)->whereIn('type', Restriction::replacedBy($case['type']));
                // Cases scheduled for later give way; what they had cut short is kept.
                $later = $same()->where('starts_at', '>=', $starts)->get();
                $cut = [];

                foreach ($later as $old) {
                    $cut += $old->replaced ?? [];
                }

                $this->close($same()->where('starts_at', '>=', $starts), $administrator->getKey(), null, superseded: true);

                // What applies now stays until the new case begins.
                foreach ($same()->where('starts_at', '<', $starts)->get() as $old) {
                    if ($old->ends_at === null || $old->ends_at > $starts) {
                        $cut += [$old->getKey() => $old->ends_at?->toDateTimeString()];
                        $this->end($old, $starts->toDateTimeString());
                    }
                }

                $case['replaced'] = $cut ?: null;
            } else {
                $this->close($this->unfinished($subject)->whereIn('type', Restriction::replacedBy($case['type'])), $administrator->getKey(), null, superseded: true);
            }

            if ($case['type'] === RestrictionType::Email->value && $subject instanceof User) {
                $case['previous_verified_at'] = $subject->email_verified_at ?? $replaced?->previous_verified_at;
            }

            $restriction = Restriction::query()->create($case + [
                'subject_type' => $this->typeOf($subject),
                'subject_id' => $subject->getKey(),
                'starts_at' => now(),
                'created_by' => $administrator->getKey(),
                'locale' => $subject instanceof User ? RecipientLocale::of($subject) : null,
            ]);

            foreach ($bans as $ban) {
                RegistrationBan::query()->create($ban + ['restriction_id' => $restriction->getKey(), 'ends_at' => $banDays === null ? $restriction->ends_at : $restriction->starts_at->copy()->addDays($banDays)]);
            }

            if ($subject instanceof User) {
                if (in_array($restriction->type, Restriction::BLOCKING, true)) {
                    // A new token ends every "remember me" cookie. Open sessions end
                    // on their next request (SignOutBlockedUsers).
                    $subject->forceFill(['remember_token' => Str::random(60)])->save();
                } elseif ($restriction->type === RestrictionType::Email->value) {
                    // The "verified" middleware holds the account until the link is used.
                    User::query()->whereKey($subject->getKey())->toBase()->update(['email_verified_at' => null]);
                }

                $subject->setAttribute('has_cases', true);
                $subject->syncOriginalAttribute('has_cases');
                $subject->unsetRelation('liveRestrictions');
            }

            $this->journal->record($administrator, $this->action($subject, $restriction->type, false), $subject,
                $replaced ? $this->summary($replaced) : null, $this->summary($restriction), $restriction->reason_code);

            return $restriction;
        });

        $this->forgetCases();

        if ($endSessions && $subject instanceof User) {
            app(SessionRegistry::class)->end($subject);
        }

        // A closed group stops reaching the sockets that are already subscribed.
        if ($subject instanceof Group && $subject->conversation !== null) {
            ConversationAccessRevoked::dispatch($subject->conversation->getKey(), $subject->conversation->participants()->get()
                ->map(static fn ($member): array => ['type' => $member->participantable_type, 'id' => $member->participantable_id])->all());
        }

        if ($notify && $subject instanceof User) {
            // A mail server that is down must not undo the restriction.
            rescue(fn () => $subject->notify((new RestrictionNotice($restriction))->locale(RecipientLocale::of($subject))));
        }

        return $restriction;
    }

    public function lift(User $administrator, User|Group $subject, int $case, ?string $why): void
    {
        // Nobody lifts their own case, and only an ADMIN_EMAILS administrator that of other staff.
        abort_if($subject instanceof User && ($subject->is($administrator) || ($subject->isStaff() && ! $administrator->isAdministrator())), 403);

        DB::transaction(function () use ($administrator, $subject, $case, $why): void {
            $restriction = $this->unfinished($subject)->find($case);

            if ($restriction === null) {
                return;
            }

            $this->close($this->unfinished($subject)->whereKey($case), $administrator->getKey(), $why);

            // A case called off before it began gives back what it had cut short.
            if ($restriction->starts_at->isFuture()) {
                foreach (Restriction::query()->whereKey(array_keys($restriction->replaced ?? []))->scopes(['notLifted'])->get() as $old) {
                    $this->end($old, $restriction->replaced[$old->getKey()]);
                }
            }

            if ($subject instanceof User) {
                if ($restriction->type === RestrictionType::Email->value && $restriction->previous_verified_at !== null) {
                    User::query()->whereKey($subject->getKey())->scopes(['unverified'])->toBase()
                        ->update(['email_verified_at' => $restriction->previous_verified_at]);
                }

                $subject->unsetRelation('liveRestrictions');
            }

            $this->journal->record($administrator, $this->action($subject, $restriction->type, true), $subject,
                $this->summary($restriction), filled($why) ? ['why' => $why] : null, $restriction->reason_code);
        });

        $this->forgetCases();
    }

    /** The person did what the case waited for: a new password or a confirmed address. */
    public function fulfilled(User $user, string $type): void
    {
        $this->close($this->unfinished($user)->scopes(['ofType' => [$type]]), null, null);
        $user->unsetRelation('liveRestrictions');
    }

    public function passwordChanged(User $user): void
    {
        if (Restriction::available()) {
            $this->fulfilled($user, RestrictionType::Password->value);
        }
    }

    /** The group cases read earlier in this request or job are read again. */
    private function forgetCases(): void
    {
        app()->forgetInstance(Enforcement::class);
    }

    /** Moves the end of a case, and of what it bans from registering. */
    private function end(Restriction $case, ?string $at): void
    {
        $case->update(['ends_at' => $at]);
        RegistrationBan::query()->where('restriction_id', $case->getKey())->update(['ends_at' => $at]);
    }

    /** Keeping an account out is "blocked"; a warning or a limit is only "restricted". */
    private function action(User|Group $subject, string $type, bool $lifted): string
    {
        if ($subject instanceof Group || in_array($type, Restriction::BLOCKING, true)) {
            return $this->typeOf($subject).($lifted ? '_unblocked' : '_blocked');
        }

        return $lifted ? 'user_unrestricted' : 'user_restricted';
    }

    /** @return Builder<Restriction> */
    private function unfinished(User|Group $subject): Builder
    {
        return Restriction::query()->scopes(['unfinished'])
            ->where('subject_type', $this->typeOf($subject))->where('subject_id', $subject->getKey());
    }

    /** @param Builder<Restriction> $cases */
    private function close(Builder $cases, ?int $by, ?string $why, bool $superseded = false): void
    {
        $ids = $cases->pluck('id')->all();

        if ($ids !== []) {
            // A mass update skips the model's casts.
            Restriction::query()->whereKey($ids)->update(['lifted_at' => now(), 'lifted_by' => $by, 'lift_reason' => $why === null ? null : Crypt::encryptString($why)]);

            if ($superseded) {
                Restriction::query()->whereKey($ids)->where('starts_at', '<=', now())->update(['superseded' => true]);
            }
            RegistrationBan::query()->whereIn('restriction_id', $ids)->delete();
        }
    }

    private function typeOf(Model $subject): string
    {
        return $subject instanceof Group ? 'group' : 'user';
    }

    /** @return array<string, mixed> */
    private function summary(Restriction $restriction): array
    {
        return array_filter([
            'case' => $restriction->getKey(),
            'type' => $restriction->type,
            'actions' => $restriction->actions,
            'ends_at' => $restriction->ends_at?->toIso8601String(),
        ]);
    }
}
