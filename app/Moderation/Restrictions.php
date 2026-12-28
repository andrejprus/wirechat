<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
     */
    public function restrict(User $administrator, User|Group $subject, array $case, bool $notify = false, array $bans = []): Restriction
    {
        abort_if($subject instanceof User && ($subject->is($administrator) || $subject->isAdministrator()), 403);

        $restriction = DB::transaction(function () use ($administrator, $subject, $case, $bans): Restriction {
            $replaced = $this->unfinished($subject)->whereIn('type', Restriction::replacedBy($case['type']))->latest('id')->first();
            $starts = $case['starts_at'] ?? now();

            if ($starts->isFuture()) {
                // What applies now stays until the new case begins.
                $this->unfinished($subject)->whereIn('type', Restriction::replacedBy($case['type']))->where('starts_at', '<', $starts)
                    ->where(fn (Builder $ends) => $ends->whereNull('ends_at')->orWhere('ends_at', '>', $starts))
                    ->get()->each(function (Restriction $old) use ($starts): void {
                        $old->update(['ends_at' => $starts]);
                        RegistrationBan::query()->where('restriction_id', $old->getKey())->update(['ends_at' => $starts]);
                    });
                $this->close($this->unfinished($subject)->whereIn('type', Restriction::replacedBy($case['type']))->where('starts_at', '>=', $starts), $administrator->getKey(), null);
            } else {
                $this->close($this->unfinished($subject)->whereIn('type', Restriction::replacedBy($case['type'])), $administrator->getKey(), null);
            }

            if ($case['type'] === 'email' && $subject instanceof User) {
                $case['previous_verified_at'] = $subject->email_verified_at ?? $replaced?->previous_verified_at;
            }

            $restriction = Restriction::query()->create($case + [
                'subject_type' => $this->typeOf($subject),
                'subject_id' => $subject->getKey(),
                'starts_at' => now(),
                'created_by' => $administrator->getKey(),
            ]);

            foreach ($bans as $ban) {
                RegistrationBan::query()->create($ban + ['restriction_id' => $restriction->getKey(), 'ends_at' => $restriction->ends_at]);
            }

            if ($subject instanceof User) {
                if (in_array($restriction->type, Restriction::BLOCKING, true)) {
                    // A new token ends every "remember me" cookie. Open sessions end
                    // on their next request (SignOutBlockedUsers).
                    $subject->forceFill(['remember_token' => Str::random(60)])->save();
                } elseif ($restriction->type === 'email') {
                    // The "verified" middleware holds the account until the link is used.
                    User::query()->whereKey($subject->getKey())->toBase()->update(['email_verified_at' => null]);
                }

                $subject->unsetRelation('liveRestrictions');
            }

            $this->journal->record($administrator, $this->action($subject, $restriction->type, false), $subject,
                $replaced ? $this->summary($replaced) : null, $this->summary($restriction), $restriction->reason_code);

            return $restriction;
        });

        if ($notify && $subject instanceof User) {
            // A mail server that is down must not undo the restriction.
            rescue(fn () => $subject->notify((new RestrictionNotice($restriction))->locale(RecipientLocale::of($subject))));
        }

        return $restriction;
    }

    public function lift(User $administrator, User|Group $subject, int $case, ?string $why): void
    {
        DB::transaction(function () use ($administrator, $subject, $case, $why): void {
            $restriction = $this->unfinished($subject)->find($case);

            if ($restriction === null) {
                return;
            }

            $this->close($this->unfinished($subject)->whereKey($case), $administrator->getKey(), $why);

            if ($subject instanceof User) {
                if ($restriction->type === 'email' && $restriction->previous_verified_at !== null) {
                    User::query()->whereKey($subject->getKey())->whereNull('email_verified_at')->toBase()
                        ->update(['email_verified_at' => $restriction->previous_verified_at]);
                }

                $subject->unsetRelation('liveRestrictions');
            }

            $this->journal->record($administrator, $this->action($subject, $restriction->type, true), $subject,
                $this->summary($restriction), filled($why) ? ['why' => $why] : null, $restriction->reason_code);
        });
    }

    /** The person did what the case waited for: a new password or a confirmed address. */
    public function fulfilled(User $user, string $type): void
    {
        $this->close($this->unfinished($user)->where('type', $type), null, null);
        $user->unsetRelation('liveRestrictions');
    }

    public function passwordChanged(User $user): void
    {
        if (Restriction::available()) {
            $this->fulfilled($user, 'password');
        }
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
    private function close(Builder $cases, ?int $by, ?string $why): void
    {
        $ids = $cases->pluck('id')->all();

        if ($ids !== []) {
            Restriction::query()->whereKey($ids)->update(['lifted_at' => now(), 'lifted_by' => $by, 'lift_reason' => $why]);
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
