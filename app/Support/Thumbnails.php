<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Throwable;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;

/**
 * The resized copies of an image attachment: WebP, in sizes chosen here, made once
 * and kept beside the file. Re-encoding drops the metadata of the original.
 */
class Thumbnails
{
    /** The longest side of each size, in pixels. Nothing is enlarged. */
    public const array SIZES = ['small' => 256, 'large' => 960];

    /** Decoding takes several bytes per pixel, so larger images keep their original. */
    private const int MAX_PIXELS = 24_000_000;

    private const int MAX_BYTES = 30 * 1024 * 1024;

    private const array INPUT = ['image/jpeg', 'image/png', 'image/webp'];

    /** Whether this server can make them. */
    public static function available(): bool
    {
        return class_exists(ImageManager::class) && app()->bound('image') && self::driver() !== null;
    }

    /** Whether the recorded type is one that is resized at all: no SVG, no GIF. */
    public static function supports(Attachment $attachment): bool
    {
        return in_array((string) $attachment->mime_type, self::INPUT, true);
    }

    public static function path(string $source, string $size): string
    {
        return "{$source}.{$size}.webp";
    }

    /**
     * The path of the resized copy, made now if there is none. Null when the file
     * is to be served as it is: missing, too large, animated or not readable.
     */
    public static function make(Attachment $attachment, string $size): ?string
    {
        $source = (string) $attachment->file_path;

        if (! isset(self::SIZES[$size]) || $source === '' || ! self::supports($attachment) || ! self::available()) {
            return null;
        }

        // The copy stays beside its source.
        $disk = Storage::disk(Wirechat::storage()->diskOf($source));
        $target = self::path($source, $size);

        // Only the copy this application made is served: its hash is kept when it is written.
        $made = 'wirechat:thumbnail:'.hash('sha256', $target);

        if ($disk->exists($target)) {
            if (hash_equals((string) Cache::get($made), hash('sha256', (string) $disk->get($target)))) {
                return $target;
            }

            $disk->delete($target);
        }

        $part = $target.'.'.Str::random(8);

        try {
            if (! $disk->exists($source) || $disk->size($source) > self::MAX_BYTES) {
                return null;
            }

            $bytes = (string) $disk->get($source);

            if (! self::canDecode($bytes)) {
                return null;
            }

            $driver = (string) self::driver();
            $webp = app('image')->fromBytes($bytes)->using($driver)
                ->orient()
                ->scale(self::SIZES[$size], self::SIZES[$size])
                ->toWebp()
                ->quality(80)
                ->toBytes();

            $webp = $driver === 'imagick' ? self::strip($webp) : $webp;

            // Renamed into place, so that nobody is sent half a file. A disk may
            // answer false instead of throwing.
            if (! $disk->put($part, $webp) || ! $disk->move($part, $target)) {
                $disk->delete($part);

                return null;
            }

            Cache::forever($made, hash('sha256', $webp));
        } catch (Throwable $exception) {
            report($exception);
            rescue(fn () => $disk->delete($part), report: false);

            return null;
        }

        // Deleted while it was being resized: take the copy away again.
        if (! $attachment->newQuery()->whereKey($attachment->getKey())->exists()) {
            $disk->delete($target);

            return null;
        }

        return $target;
    }

    /** Removes the copies of a file that is being deleted. */
    public static function delete(string $source): void
    {
        if ($source === '') {
            return;
        }

        foreach (Wirechat::storage()->disks() as $name) {
            $disk = Storage::disk($name);

            foreach (array_keys(self::SIZES) as $size) {
                if ($disk->exists(self::path($source, $size))) {
                    $disk->delete(self::path($source, $size));
                }
            }
        }
    }

    /**
     * Read from the header, before any pixel is decoded.
     */
    private static function canDecode(string $bytes): bool
    {
        $info = @getimagesizefromstring($bytes);

        if ($info === false || ! in_array($info['mime'], self::INPUT, true)) {
            return false;
        }

        // Animated WebP (a flag in the extended header) and APNG (a chunk before the pixels).
        if ($info['mime'] === 'image/webp' && substr($bytes, 12, 4) === 'VP8X' && (ord($bytes[20]) & 0x02) !== 0) {
            return false;
        }

        if ($info['mime'] === 'image/png' && str_contains(Str::before($bytes, 'IDAT'), 'acTL')) {
            return false;
        }

        $pixels = $info[0] * $info[1];
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        // GD holds the source and, while turning it, a second copy of it.
        return $pixels <= self::MAX_PIXELS
            && ($limit <= 0 || memory_get_usage() + $pixels * 10 < $limit);
    }

    private static function driver(): ?string
    {
        if (function_exists('imagewebp')) {
            return 'gd';
        }

        return class_exists(\Imagick::class) && \Imagick::queryFormats('WEBP') !== [] ? 'imagick' : null;
    }

    /** Imagick keeps the profiles of the source when it encodes; GD never does. */
    private static function strip(string $bytes): string
    {
        $image = new \Imagick;
        $image->readImageBlob($bytes);
        $image->stripImage();

        return $image->getImageBlob();
    }
}
