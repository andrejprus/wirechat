<?php

namespace Wirechat\Wirechat\Services;

use BackedEnum;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Wirechat\Wirechat\Enums\StorageVisibility;

class StorageService
{
    /**
     * Get the wirechat storage disk from the configuration.
     *
     * @return string The storage disk.
     */
    public static function disk(): string
    {
        return (string) config('wirechat.storage.disk')
            ?: config('wirechat.attachments.storage_disk', 'public');
    }

    /**
     * The disk that keeps message files away from the web, or null when the
     * host has not chosen one.
     */
    public static function privateDisk(): ?string
    {
        $disk = (string) config('wirechat.storage.private_disk');

        return $disk === '' || $disk === self::disk() ? null : $disk;
    }

    /** Where a new message file is stored. */
    public static function messageDisk(): string
    {
        return self::privateDisk() ?? self::disk();
    }

    /** Whether group photos are private too: wirechat.storage.protect_group_photos with a private disk. */
    public static function protectsGroupPhotos(): bool
    {
        return self::privateDisk() !== null
            && filter_var(config('wirechat.storage.protect_group_photos', false), FILTER_VALIDATE_BOOL);
    }

    /** Where a new group photo is stored. */
    public static function groupPhotoDisk(): string
    {
        return self::protectsGroupPhotos() ? self::messageDisk() : self::disk();
    }

    /** How long a link to a file works, or null when links to message files do not expire. */
    public static function linkMinutes(): ?int
    {
        $minutes = (int) config('wirechat.storage.link_minutes');

        return $minutes > 0 ? $minutes : null;
    }

    /**
     * The address of a file route. With a lifetime it is signed and stops working
     * after one to two lifetimes: the expiry is rounded, so that the address, and
     * with it the browser's copy, stays the same from one render to the next.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function fileRoute(string $name, array $parameters, ?int $minutes): string
    {
        if ($minutes === null) {
            return route($name, $parameters);
        }

        $window = $minutes * 60;
        $expires = now()->setTimestamp((intdiv(now()->getTimestamp(), $window) + 2) * $window);

        return url(URL::temporarySignedRoute($name, $expires, $parameters, absolute: false));
    }

    /** @return list<string> every disk that may hold an attachment */
    public static function disks(): array
    {
        return array_values(array_unique([self::disk(), self::messageDisk()]));
    }

    /**
     * The disk that holds a stored file: files not moved yet, and group photos
     * that are not protected, are on the public one.
     */
    public static function diskOf(string $path): string
    {
        $private = self::privateDisk();

        return $private !== null && $path !== '' && Storage::disk($private)->exists($path) ? $private : self::disk();
    }

    /**
     * Get the configured storage visibility for Wirechat.
     *
     * Reads from `wirechat.storage.visibility`.
     * Falls back to `wirechat.attachments.disk_visibility`.
     *
     * @return string Either 'public' or 'private'.
     */
    public static function visibility(): string
    {
        $visibility = config('wirechat.storage.visibility')
            ?: config('wirechat.attachments.disk_visibility', StorageVisibility::PUBLIC);

        return (string) ($visibility instanceof BackedEnum ? $visibility->value : $visibility);
    }

    /**
     * Whether message attachments are served through the membership check.
     */
    public static function protectsAttachments(): bool
    {
        // A file on a private disk has no other address.
        return self::privateDisk() !== null
            || filter_var(config('wirechat.storage.protect_attachments', false), FILTER_VALIDATE_BOOL);
    }

    /**
     * --------------------
     * Directories
     * i.e attachments , reports etc
     * -----------------
     */

    /**
     * Attachments directory
     *
     * @return string The storage directory path.
     */
    public static function attachmentsDirectory(): string
    {
        return (string) config('wirechat.storage.directories.attachments')
            ?: config('wirechat.attachments.storage_folder', 'attachments');
    }
}
