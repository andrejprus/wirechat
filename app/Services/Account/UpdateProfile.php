<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class UpdateProfile
{
    public static function version(User $user): string
    {
        return hash('sha256', json_encode([$user->name, $user->getAttributes()['avatar_url'] ?? null], JSON_THROW_ON_ERROR));
    }

    public function handle(User $account, string $version, string $name, mixed $photo): void
    {
        $jpeg = $photo === null || $photo === 'remove' ? null : ProfilePhoto::encode($photo);
        $connection = $account->getConnection();

        $connection->transaction(function () use ($account, $connection, $version, $name, $photo, $jpeg) {
            $user = $account->newQuery()->lockForUpdate()->findOrFail($account->getKey());
            abort_unless($user->hasVerifiedEmail(), 403);

            if ($version !== self::version($user)) {
                throw ValidationException::withMessages(['name' => __('app::auth.photo.stale')]);
            }

            $user->name = $name;
            if ($photo !== null) {
                $previous = ProfilePhoto::path($user);
                if (! ProfilePhoto::canEdit($user) || ($jpeg === null && $previous === null)) {
                    ProfilePhoto::invalid();
                }

                $path = null;
                if ($jpeg !== null) {
                    $path = 'profile-photos/'.$user->getKey().'/'.bin2hex(random_bytes(20)).'.jpg';
                    $connection->afterRollBack(static fn () => ProfilePhoto::delete($path));
                    if (! Storage::disk('local')->put($path, $jpeg, 'private')) {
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
        });

        $account->refresh();
    }
}
