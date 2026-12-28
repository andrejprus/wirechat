<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Restrictions
{
    public function __construct(private readonly Journal $journal) {}

    /**
     * Replaces whatever applies to the account now. Administrators, the one
     * acting included, cannot be restricted.
     *
     * @param  array{type: string, reason_code: string, custom_reason: ?string, comment: ?string, note: ?string, ends_at: ?Carbon}  $case
     */
    public function restrict(User $administrator, User $user, array $case, bool $notify): Restriction
    {
        abort_if($user->is($administrator) || $user->isAdministrator(), 403);

        $restriction = DB::transaction(function () use ($administrator, $user, $case): Restriction {
            $replaced = $user->blockingRestrictions()->first();
            $this->close($user, $administrator->getKey(), null);

            $restriction = Restriction::query()->create($case + [
                'subject_type' => 'user',
                'subject_id' => $user->getKey(),
                'starts_at' => now(),
                'created_by' => $administrator->getKey(),
            ]);

            // A new token ends every "remember me" cookie. Open sessions end on
            // their next request (SignOutBlockedUsers).
            $user->forceFill(['remember_token' => Str::random(60)])->save();
            $user->unsetRelation('blockingRestrictions');

            $this->journal->record($administrator, 'user_blocked', $user, $replaced ? $this->summary($replaced) : null, $this->summary($restriction), $restriction->reason_code);

            return $restriction;
        });

        if ($notify) {
            // A mail server that is down must not undo the restriction.
            rescue(fn () => $user->notify((new RestrictionNotice($restriction))->locale(RecipientLocale::of($user))));
        }

        return $restriction;
    }

    public function lift(User $administrator, User $user, ?string $why): void
    {
        DB::transaction(function () use ($administrator, $user, $why): void {
            $restriction = $user->blockingRestrictions()->first();

            if ($restriction === null) {
                return;
            }

            $this->close($user, $administrator->getKey(), $why);
            $this->journal->record($administrator, 'user_unblocked', $user, $this->summary($restriction), filled($why) ? ['why' => $why] : null, $restriction->reason_code);
        });
    }

    /** A case that lasts until the password changes ends when it does. */
    public function passwordChanged(User $user): void
    {
        if (! Restriction::available()) {
            return;
        }

        $user->blockingRestrictions()->where('type', 'password')->update(['lifted_at' => now()]);
        $user->unsetRelation('blockingRestrictions');
    }

    private function close(User $user, int $by, ?string $why): void
    {
        $user->blockingRestrictions()->update(['lifted_at' => now(), 'lifted_by' => $by, 'lift_reason' => $why]);
        $user->unsetRelation('blockingRestrictions');
    }

    /** @return array<string, mixed> */
    private function summary(Restriction $restriction): array
    {
        return ['case' => $restriction->getKey(), 'type' => $restriction->type, 'ends_at' => $restriction->ends_at?->toIso8601String()];
    }
}
