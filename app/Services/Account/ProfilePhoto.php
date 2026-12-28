<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class ProfilePhoto
{
    public const int SIZE = 512;

    private const string PREFIX = 'data:image/jpeg;base64,';

    private const int MAX_BYTES = 524288;

    public static function supported(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagejpeg');
    }

    /** Only handle photos issued for this account, even if a legacy column contains a URL or another user's path. */
    public static function path(User $user): ?string
    {
        $path = $user->getAttributes()['avatar_url'] ?? null;

        if (is_string($path) && preg_match('~\Aprofile-photos/([1-9][0-9]*)/[a-f0-9]{40}\.jpg\z~', $path, $parts)
            && $parts[1] === (string) $user->getKey()) {
            return $path;
        }

        return null;
    }

    public static function canEdit(User $user): bool
    {
        $attributes = $user->getAttributes();

        return array_key_exists('avatar_url', $attributes)
            && (blank($attributes['avatar_url']) || self::path($user) !== null);
    }

    public static function encode(mixed $input): string
    {
        if (! self::supported() || ! is_string($input) || ! str_starts_with($input, self::PREFIX)
            || strlen($input) > strlen(self::PREFIX) + 4 * (int) ceil(self::MAX_BYTES / 3)) {
            self::invalid();
        }

        $bytes = base64_decode(substr($input, strlen(self::PREFIX)), true);
        $size = $bytes !== false && strlen($bytes) <= self::MAX_BYTES ? @getimagesizefromstring($bytes) : false;

        // Bound memory use before decoding. Re-encoding drops metadata and bytes after the JPEG.
        if (! $size || $size[0] !== self::SIZE || $size[1] !== self::SIZE || $size[2] !== IMAGETYPE_JPEG) {
            self::invalid();
        }

        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            self::invalid();
        }

        ob_start();
        try {
            if (! imagejpeg($image, null, 82) || ! ($jpeg = ob_get_contents())) {
                throw new RuntimeException('Failed to encode the profile photo.');
            }

            return $jpeg;
        } finally {
            ob_end_clean();
        }
    }

    public static function invalid(): never
    {
        throw ValidationException::withMessages(['photo' => __('app::auth.photo.invalid')]);
    }

    public static function delete(string $path): void
    {
        rescue(static function () use ($path) {
            if (! Storage::disk('local')->delete($path)) {
                throw new RuntimeException('Failed to remove a superseded profile photo.');
            }
        });
    }
}
