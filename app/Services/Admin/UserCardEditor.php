<?php

namespace App\Services\Admin;

use App\Admin\TwoFactor;
use App\Models\User;
use App\Moderation\AdminNote;
use App\Moderation\Journal;
use App\Moderation\SecurityNotice;
use App\Services\Account\ProfileDetails;
use App\Services\Account\ProfilePhoto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Wirechat\Wirechat\Services\Statuses;

/**
 * What an administrator writes to somebody's account from its card. The card
 * decides who may, checks the input and asks for the password first.
 */
class UserCardEditor
{
    public function __construct(private readonly Journal $journal, private readonly AccountSessions $sessions) {}

    /** @return array{card: array<string, string>, notes: string, tags: string} */
    public function fields(User $user): array
    {
        $profile = ProfileDetails::available() ? $user->profile()->first() : null;
        $note = AdminNote::query()->find($user->getKey());

        return [
            'card' => ['name' => (string) $user->name, 'email' => (string) $user->email]
                + array_map(static fn (mixed $value): string => (string) $value, ProfileDetails::form($profile)),
            'notes' => (string) $note?->notes,
            'tags' => (string) $note?->tags,
        ];
    }

    /**
     * A changed address is told to the old one, ends the sessions of anybody but
     * the administrator and has to be confirmed again.
     *
     * @param  string|null  $email  the new address, null when it stays
     * @param  array<string, mixed>  $details  the checked profile fields
     */
    public function save(User $administrator, User $user, string $name, ?string $email, array $details, string $notes, string $tags): void
    {
        $previous = $user->email;
        $before = $this->fields($user);

        $user->getConnection()->transaction(function () use ($user, $administrator, $before, $name, $email, $details, $notes, $tags): void {
            if ($email !== null) {
                // A reset link sent to the old address dies with it.
                Password::deleteToken($user);
                $user->forceFill(['email' => $email, 'email_verified_at' => null]);
            }

            $user->forceFill(['name' => $name])->save();

            if ($details !== []) {
                $profile = $user->profile()->first() ?? $user->profile()->make();
                $profile->fill($details);

                if ($profile->exists || array_filter($details)) {
                    $profile->save();
                }
            }

            AdminNote::query()->updateOrCreate(['user_id' => $user->getKey()], ['notes' => trim($notes) ?: null, 'tags' => trim($tags) ?: null]);

            $after = $this->fields($user->unsetRelation('profile'));
            $changed = array_keys(array_diff_assoc($after['card'], $before['card']));

            foreach (['notes', 'tags'] as $field) {
                if ($after[$field] !== $before[$field]) {
                    $changed[] = $field;
                }
            }

            // Only which fields: the journal cannot be corrected or erased later.
            if ($changed !== []) {
                $this->journal->record($administrator, 'user_edited', $user, null, ['fields' => $changed]);
            }
        });

        if ($email !== null) {
            SecurityNotice::send($user, $previous, 'email_changed');

            if (! $user->is($administrator)) {
                $this->sessions->end($administrator, $user);
            }

            rescue(static fn () => $user->sendEmailVerificationNotification());
        }
    }

    /** Null takes the photo away. The file it replaces is deleted. */
    public function replacePhoto(User $administrator, User $user, ?string $path): void
    {
        $old = ProfilePhoto::path($user);
        $user->forceFill(['avatar_url' => $path])->save();

        if ($old !== null && $old !== $path) {
            ProfilePhoto::delete($old);
        }

        $this->journal->record($administrator, 'user_edited', $user, null, ['fields' => ['photo']]);
    }

    public function removeStatus(User $administrator, User $user): void
    {
        $user->getConnection()->transaction(function () use ($administrator, $user): void {
            app(Statuses::class)->clear($user);
            $this->journal->record($administrator, 'status_removed', $user);
        });
    }

    /** For an owner who lost the second step. An account without one is left as it is. */
    public function resetTwoFactor(User $administrator, User $user): void
    {
        $reset = $user->getConnection()->transaction(function () use ($administrator, $user): bool {
            if (DB::table('two_factor')->where('user_id', $user->getKey())->delete() === 0) {
                return false;
            }

            $this->journal->record($administrator, 'two_factor_reset', $user);

            return true;
        });

        if ($reset) {
            RateLimiter::clear(TwoFactor::failuresKey($user));
            SecurityNotice::send($user, $user->email, 'two_factor_reset');

            if (! $user->is($administrator)) {
                $this->sessions->end($administrator, $user);
            }
        }
    }
}
