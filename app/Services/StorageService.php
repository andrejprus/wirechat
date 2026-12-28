<?php

namespace Wirechat\Wirechat\Services;

use BackedEnum;
use Illuminate\Support\Facades\Storage;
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

    /** @return list<string> every disk that may hold an attachment */
    public static function disks(): array
    {
        return array_values(array_unique([self::disk(), self::messageDisk()]));
    }

    /**
     * The disk that holds a stored file: group photos and files not moved yet
     * are on the public one.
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
