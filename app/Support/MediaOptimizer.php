<?php

namespace Wirechat\Wirechat\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Makes what people send small before it is kept: photos are scaled down and
 * encoded anew here, videos are transcoded with ffmpeg by a queued job. The
 * browser's own compression is never trusted. Nothing gets bigger.
 */
class MediaOptimizer
{
    public const int PHOTO_SIDE = 1280;

    public const int PHOTO_QUALITY = 82;

    /** A group photo is only ever shown small. */
    public const int AVATAR_SIDE = 640;

    /** Text in a screenshot has to stay readable. */
    public const int SCREENSHOT_SIDE = 1920;

    /** The shorter side of a stored video. */
    public const int VIDEO_SIDE = 720;

    /** A larger picture cannot be decoded here. */
    private const int MAX_PIXELS = 64_000_000;

    /** Whether a picture has more pixels than can ever be made smaller. */
    public static function oversized(string $bytes): bool
    {
        $info = @getimagesizefromstring($bytes);

        return $info !== false && $info[0] * $info[1] > self::MAX_PIXELS;
    }

    /**
     * The smaller form of a JPEG, PNG or WebP, upright and without metadata. An
     * animation, another kind (GIF for one) or what cannot be read is null: keep it.
     *
     * @return array{bytes: string, extension: string, mime: string}|null
     */
    public static function image(string $bytes, int $side = self::PHOTO_SIDE, int $quality = self::PHOTO_QUALITY): ?array
    {
        $info = @getimagesizefromstring($bytes);
        $type = $info === false ? null : $info['mime'];

        if (! in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $stripped = ImageMetadata::stripped($bytes);
        $clean = $stripped ?? $bytes;
        $kept = ['bytes' => $clean, 'mime' => $type, 'extension' => $type === 'image/jpeg' ? 'jpg' : substr($type, 6)];
        $animated = ($type === 'image/webp' && substr($bytes, 12, 4) === 'VP8X' && (ord($bytes[20]) & 0x02) !== 0)
            || ($type === 'image/png' && str_contains(Str::before($bytes, 'IDAT'), 'acTL'));

        if ($animated || ! function_exists('imagecreatefromstring') || $info[0] * $info[1] > self::MAX_PIXELS) {
            return $kept;
        }

        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        // GD holds the source and, while turning it, a second copy of it.
        $needed = memory_get_usage() + $info[0] * $info[1] * 11 + 32 * 1024 * 1024;

        if ($limit > 0 && $needed > $limit) {
            ini_set('memory_limit', (string) $needed);
        }

        try {
            $source = @imagecreatefromstring($bytes);

            if ($source === false) {
                return $kept;
            }

            $source = self::upright($source, ImageMetadata::orientation($bytes));
            $width = imagesx($source);
            $height = imagesy($source);
            $scale = min(1, $side / max($width, $height));
            $target = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
            imagealphablending($target, false);
            imagesavealpha($target, true);
            imagecopyresampled($target, $source, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);
            unset($source);

            $made = ['bytes' => self::encode($target, $type, $quality), 'mime' => $type, 'extension' => $kept['extension']];

            // A photograph saved as PNG is far smaller as JPEG; drawings are not.
            if ($type === 'image/png' && self::opaque($target)) {
                $jpeg = self::encode($target, 'image/jpeg', $quality);

                if (strlen($jpeg) < strlen($made['bytes']) * 0.7) {
                    $made = ['bytes' => $jpeg, 'mime' => 'image/jpeg', 'extension' => 'jpg'];
                }
            }

            // At the same size, a second encoding has to be worth what it loses.
            // Where the metadata could not be cut out, only the new encoding is without it.
            $worth = $stripped === null || strlen($made['bytes']) < strlen($clean) * ($scale < 1 ? 1 : 0.9);

            return $worth && $made['bytes'] !== '' ? $made : $kept;
        } catch (Throwable $failure) {
            report($failure);

            return $kept;
        } finally {
            if ($limit > 0 && $needed > $limit && memory_get_usage() < $limit) {
                ini_set('memory_limit', (string) $limit);
            }
        }
    }

    /**
     * Stores an uploaded picture optimised, and any other file as it is.
     *
     * @return string|false the path on the disk
     */
    public static function store(UploadedFile $file, string $directory, string $disk, int $side = self::SCREENSHOT_SIDE): string|false
    {
        $image = self::image((string) $file->get(), $side);

        if ($image === null) {
            return $file->store($directory, $disk);
        }

        $path = trim($directory.'/'.Str::random(40).'.'.$image['extension'], '/');

        return Storage::disk($disk)->put($path, $image['bytes']) ? $path : false;
    }

    /** The configured or found ffmpeg or ffprobe; null when the server has none. */
    public static function binary(string $name): ?string
    {
        $configured = config("wirechat.media.{$name}");

        // A path that is not there, as on another machine, does not switch the tool off.
        if (is_string($configured) && $configured !== '' && is_executable($configured)) {
            return $configured;
        }

        // A web server's or worker's PATH is often the system's only.
        return (new ExecutableFinder)->find($name, null, ['/opt/homebrew/bin', '/usr/local/bin']);
    }

    /**
     * H.264 and AAC in MP4, at most 720p and 30 frames a second. False when
     * there is no ffmpeg, it fails, or its result is cut short.
     */
    public static function video(string $source, string $target, int $timeout = 540): bool
    {
        $ffmpeg = self::binary('ffmpeg');

        if ($ffmpeg === null) {
            return false;
        }

        $side = self::VIDEO_SIDE;
        $scale = "scale='trunc(iw*min(1,{$side}/min(iw,ih))/2)*2':'trunc(ih*min(1,{$side}/min(iw,ih))/2)*2'";

        $process = new Process([
            $ffmpeg, '-nostdin', '-y', '-v', 'error',
            // An upload is not to make ffmpeg open other files or addresses.
            '-protocol_whitelist', 'file', '-format_whitelist', 'mov,mp4,m4a,3gp,3g2,mj2,matroska,webm',
            '-i', $source,
            '-map', '0:v:0', '-map', '0:a:0?', '-map_metadata', '-1',
            '-vf', $scale.',format=yuv420p', '-fpsmax', '30',
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '28', '-maxrate', '2M', '-bufsize', '4M',
            '-c:a', 'aac', '-b:a', '96k', '-ac', '2',
            '-movflags', '+faststart', '-f', 'mp4', $target,
        ]);
        $process->setTimeout($timeout);

        try {
            $process->mustRun();
        } catch (Throwable $failure) {
            report($failure);

            return false;
        }

        $before = MediaDuration::probe($source);
        $after = MediaDuration::probe($target);

        return is_file($target) && filesize($target) > 0 && $after !== null
            && ($before === null || $after >= $before - max(1, $before * 0.05));
    }

    private static function upright(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        // GD turns anticlockwise.
        $angle = [3 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90][$orientation] ?? 0;

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    private static function encode(GdImage $image, string $type, int $quality): string
    {
        ob_start();

        try {
            match ($type) {
                'image/png' => imagepng($image, null, 9),
                'image/webp' => imagewebp($image, null, $quality),
                default => imagejpeg($image, null, $quality),
            };

            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private static function opaque(GdImage $image): bool
    {
        for ($x = 0, $width = imagesx($image), $height = imagesy($image); $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                if ((imagecolorat($image, $x, $y) >> 24) !== 0) {
                    return false;
                }
            }
        }

        return true;
    }
}
