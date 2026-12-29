<?php

namespace App\Services\Account;

use App\Models\User;
use App\Models\UserProfile;
use App\Moderation\RestrictionAction;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Wirechat\Wirechat\Support\WriteTransaction;

final class UpdateProfile
{
    public static function version(User $user): string
    {
        return self::versionFor($user, ProfileDetails::available() ? $user->profile()->first() : null);
    }

    public static function versionFor(User $user, ?UserProfile $profile): string
    {
        return hash('sha256', json_encode([$user->name, $user->getAttributes()['avatar_url'] ?? null, $profile?->getAttributes()], JSON_THROW_ON_ERROR));
    }

    public function handle(User $account, string $version, string $name, mixed $photo, ?array $details = null): void
    {
        abort_if($account->isForbidden(RestrictionAction::Profile), 403, __('account::restrictions.forbidden'));

        $encoded = $photo === null || $photo === 'remove' ? null : ProfilePhoto::encode($photo);
        $connection = $account->getConnection();

        WriteTransaction::run($account, function () use ($account, $connection, $version, $name, $photo, $encoded, $details) {
            $user = $account->newQuery()->findOrFail($account->getKey());
            abort_unless($user->hasVerifiedEmail(), 403);

            $available = ProfileDetails::available();
            $profile = $available ? $user->profile()->first() : null;
            if ($version !== self::versionFor($user, $profile)) {
                throw ValidationException::withMessages(['name' => __('app::auth.photo.stale')]);
            }

            if ($details !== null && $available) {
                $fields = ProfileDetails::validate($user, $details);
                if ($profile !== null || array_filter($fields)) {
                    $profile ??= $user->profile()->make();
                    if (! $profile->fill($fields)->save()) {
                        throw new RuntimeException('Failed to save profile details.');
                    }
                }
            }

            $user->name = $name;
            if ($photo !== null) {
                $previous = ProfilePhoto::path($user);
                if (! ProfilePhoto::canEdit($user) || ($encoded === null && $previous === null)) {
                    ProfilePhoto::invalid();
                }

                $path = null;
                if ($encoded !== null) {
                    $path = 'profile-photos/'.$user->getKey().'/'.bin2hex(random_bytes(20)).'.webp';
                    $connection->afterRollBack(static fn () => ProfilePhoto::delete($path));
                    if (! Storage::disk('local')->put($path, $encoded, 'private')) {
                        throw new RuntimeException('Failed to store the profile photo.');
                    }
                }
                $user->forceFill(['avatar_url' => $path]);
                if ($previous !== null) {
                    $connection->afterCommit(static fn () => ProfilePhoto::delete($previous));
                }
            }

            if (! $user->save()) {
                throw new RuntimeException('Failed to save the profile.');
            }
        }, attempts: 1);

        $account->refresh();
    }
}
