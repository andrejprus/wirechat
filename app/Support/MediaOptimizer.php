<?php

namespace Wirechat\Wirechat\Support;

use GdImage;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * The one way pictures come in: every upload is drawn anew here, so that nothing
 * is kept that a file says besides its picture, and videos are transcoded with
 * ffmpeg by a queued job. There is no switch for this. Videos and audio
 * containers are cleaned by VideoMetadata. The browser is never trusted.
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

    /** The WebP quality of a picture that loses everything it says about itself. */
    public const int CLEAN_QUALITY = 80;

    /** The longest side WebP can hold. */
    private const int WEBP_SIDE = 16383;

    private const array CLEANABLE = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/bmp', 'image/x-ms-bmp'];

    /** A larger picture is not decoded. Leaves room for a phone's 50 megapixel photos. */
    private const int MAX_PIXELS = 52_000_000;

    /** Above this one picture at a time is decoded: each takes hundreds of megabytes. */
    private const int LARGE_PIXELS = 24_000_000;

    /**
     * The only form of a new picture to keep: WebP, drawn anew upright and in
     * sRGB, saying nothing but its pixels. An animation keeps its kind and loses
     * all that does not draw it. Null when that cannot be done (damaged, too
     * large, a kind that cannot be read here such as HEIC, AVIF, TIFF or SVG):
     * refuse the file then, never keep it as it came.
     *
     * @param  int|null  $side  the longest side; null keeps the size
     * @param  bool  $square  cut to the middle square first, on white
     * @return array{bytes: string, extension: string, mime: string}|null
     */
    public static function clean(string $bytes, ?int $side = null, int $quality = self::CLEAN_QUALITY, bool $square = false): ?array
    {
        $info = @getimagesizefromstring($bytes);
        $type = $info === false ? null : $info['mime'];

        if (! in_array($type, self::CLEANABLE, true) || ! PictureContainer::complete($bytes, $type) || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        // Already in the form it would be given: not drawn anew.
        if (! $square && $type === 'image/webp' && ! PictureContainer::animated($bytes, $type)
            && ($side === null || max($info[0], $info[1]) <= $side)
            && ImageMetadata::orientation($bytes) === 1 && ColorProfile::of($bytes) === null && self::isClean($bytes)) {
            return ['bytes' => $bytes, 'mime' => $type, 'extension' => 'webp'];
        }

        if (! $square && PictureContainer::animated($bytes, $type)) {
            $cleaned = PictureContainer::cleaned($bytes, $type);

            return $cleaned === null ? null : ['bytes' => $cleaned, 'mime' => $type, 'extension' => substr($type, 6)];
        }

        if (! function_exists('imagewebp')) {
            return null;
        }

        return self::withMemoryFor($info[0] * $info[1], static function () use ($bytes, $side, $quality, $square): ?array {
            $source = @imagecreatefromstring($bytes);

            if ($source === false) {
                return null;
            }

            imagepalettetotruecolor($source);
            $source = self::upright($source, ImageMetadata::orientation($bytes));
            $width = imagesx($source);
            $height = imagesy($source);
            $left = 0;
            $top = 0;

            if ($square) {
                $edge = min($width, $height);
                $left = intdiv($width - $edge, 2);
                $top = intdiv($height - $edge, 2);
                $width = $height = $edge;
            }

            $scale = $square && $side !== null ? $side / $width : min(1, min($side ?? self::WEBP_SIDE, self::WEBP_SIDE) / max($width, $height));
            $target = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
            imagealphablending($target, false);
            imagesavealpha($target, true);
            imagecopyresampled($target, $source, 0, 0, $left, $top, imagesx($target), imagesy($target), $width, $height);
            unset($source);

            $profile = ColorProfile::of($bytes);

            if ($profile !== null) {
                ColorProfile::toSrgb($target, $profile);
            }

            if ($square) {
                $flat = imagecreatetruecolor(imagesx($target), imagesy($target));
                imagefill($flat, 0, 0, 0xFFFFFF);
                imagecopy($flat, $target, 0, 0, 0, 0, imagesx($target), imagesy($target));
                $target = $flat;
            }

            $made = self::encode($target, $quality);

            return $made === '' ? null : ['bytes' => $made, 'mime' => 'image/webp', 'extension' => 'webp'];
        });
    }

    /**
     * A stored picture without its metadata, in the same kind and with the same
     * pixels, upright as before. Null when it cannot be read through.
     */
    public static function stripped(string $bytes): ?string
    {
        $info = @getimagesizefromstring($bytes);
        $type = $info === false ? null : $info['mime'];

        if ($type === null || ! in_array($type, self::CLEANABLE, true) || ! PictureContainer::complete($bytes, $type)) {
            return null;
        }

        return match ($type) {
            'image/jpeg', 'image/png', 'image/webp' => ImageMetadata::stripped($bytes),
            'image/gif' => PictureContainer::cleaned($bytes, $type),
            // A bitmap has nowhere to say anything.
            default => $bytes,
        };
    }

    /**
     * For a file that is already stored: writes a copy without its metadata to
     * $target, pictures with the same pixels and films not encoded again. Null
     * when there is nothing to remove (documents and other files included),
     * false when it carries metadata that cannot be taken out.
     */
    public static function withoutMetadata(string $source, string $target): ?bool
    {
        $head = (string) file_get_contents($source, length: 8192);
        $picture = (substr($head, 4, 4) === 'ftyp' && in_array(substr($head, 8, 4), VideoMetadata::PICTURE_BRANDS, true))
            || ($head !== '' && str_starts_with((string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($head), 'image/'));

        if (! $picture) {
            return VideoMetadata::isClean($source) ? null : VideoMetadata::clean($source, $target);
        }

        $bytes = (string) file_get_contents($source);
        $stripped = self::stripped($bytes);

        if ($stripped === $bytes) {
            return null;
        }

        return $stripped !== null && self::isClean($stripped) && self::decodes($stripped)
            && file_put_contents($target, $stripped) === strlen($stripped);
    }

    /** Whether a stored picture already says nothing but what draws it. */
    public static function isClean(string $bytes): bool
    {
        return self::stripped($bytes) === $bytes;
    }

    /** Whether an upload is a picture: by what it holds, or by what it says it is. */
    public static function isPicture(UploadedFile $file): bool
    {
        $head = self::head($file);

        return (substr($head, 4, 4) === 'ftyp' && in_array(substr($head, 8, 4), VideoMetadata::PICTURE_BRANDS, true))
            || ($head !== '' && str_starts_with((string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($head), 'image/'))
            || str_starts_with((string) $file->getMimeType(), 'image/')
            || in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'heic', 'heif', 'avif', 'tif', 'tiff', 'svg'], true);
    }

    /**
     * Stores an upload as it may be kept: a picture drawn anew, a video or audio
     * container without its metadata, any other file as it is. What cannot be
     * cleaned is refused.
     *
     * @return string|false the path on the disk
     *
     * @throws ValidationException
     */
    public static function store(UploadedFile $file, string $directory, string $disk, int $side = self::SCREENSHOT_SIDE, string $field = 'file'): string|false
    {
        $refuse = static fn () => throw ValidationException::withMessages([$field => __('wirechat::chat.labels.upload_failed')]);

        if (! StorageRoom::has((int) $file->getSize())) {
            $refuse();
        }

        if (self::isPicture($file)) {
            $image = self::clean((string) $file->get(), $side) ?? $refuse();
            $path = trim($directory.'/'.Str::random(40).'.'.$image['extension'], '/');

            return Storage::disk($disk)->put($path, $image['bytes']) ? $path : false;
        }

        $workspace = VideoMetadata::workspace();

        try {
            $video = VideoMetadata::cleanedUpload($file, $workspace);

            if ($video === null) {
                return $file->store($directory, $disk);
            }

            if ($video === false) {
                $refuse();
            }

            $path = trim($directory.'/'.Str::random(40).'.'.($file->guessExtension() ?: 'bin'), '/');
            $stream = fopen($video, 'rb');
            $stored = $stream !== false && Storage::disk($disk)->put($path, $stream);

            if (is_resource($stream)) {
                fclose($stream);
            }

            return $stored ? $path : false;
        } finally {
            File::deleteDirectory($workspace);
        }
    }

    /** The name a stored upload is offered under: its own, with the extension of what was stored. */
    public static function storedName(UploadedFile $file, string $path): string
    {
        $name = $file->getClientOriginalName();

        return FileName::safe(str_ends_with($path, '.webp') && self::isPicture($file) ? pathinfo($name, PATHINFO_FILENAME).'.webp' : $name, null, $path);
    }

    /** The configured or found ffmpeg or ffprobe; null when the server has none or may not start programs. */
    public static function binary(string $name): ?string
    {
        // Shared hosting often switches this off, and Process throws without it.
        if (! function_exists('proc_open')) {
            return null;
        }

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
            '-protocol_whitelist', 'file', '-format_whitelist', 'mov,mp4,m4a,3gp,3g2,mj2,matroska,webm,avi',
            '-i', $source,
            '-map', '0:V:0', '-map', '0:a:0?', '-map_metadata', '-1', '-map_chapters', '-1',
            '-fflags', '+bitexact', '-flags:v', '+bitexact', '-flags:a', '+bitexact', '-empty_hdlr_name', '1',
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

    /** Whether a picture can be drawn from start to end. */
    public static function decodes(string $bytes): bool
    {
        $info = @getimagesizefromstring($bytes);

        return $info !== false && $info[0] * $info[1] <= self::MAX_PIXELS
            && self::withMemoryFor($info[0] * $info[1], static fn (): ?array => @imagecreatefromstring($bytes) === false ? null : []) !== null;
    }

    /**
     * Runs $work with room for decoding a picture of so many pixels. Null when
     * the work says so or fails.
     *
     * @template TMade of array
     *
     * @param  callable(): (TMade|null)  $work
     * @return TMade|null
     */
    private static function withMemoryFor(int $pixels, callable $work): ?array
    {
        $decode = static function () use ($pixels, $work): ?array {
            $limit = ini_parse_quantity((string) ini_get('memory_limit'));
            // GD holds the source and, while turning it, a second copy of it.
            $needed = memory_get_usage() + $pixels * 11 + 32 * 1024 * 1024;

            if ($limit > 0 && $needed > $limit) {
                ini_set('memory_limit', (string) $needed);
            }

            try {
                return $work();
            } catch (Throwable $failure) {
                report($failure);

                return null;
            } finally {
                if ($limit > 0 && $needed > $limit && memory_get_usage() < $limit) {
                    ini_set('memory_limit', (string) $limit);
                }
            }
        };

        if ($pixels <= self::LARGE_PIXELS) {
            return $decode();
        }

        $shared = static fn (): ?array => Cache::lock('wirechat:large-picture', 120)->block(20, $decode);
        $account = auth()->user();

        try {
            // An account first waits behind itself, so that it holds one place before the others.
            return $account === null
                ? $shared()
                : Cache::lock('wirechat:large-picture:'.$account::class.':'.$account->getAuthIdentifier(), 120)->block(5, $shared);
        } catch (LockTimeoutException) {
            return null;
        }
    }

    /** The first bytes of an upload, enough to tell what it is. */
    private static function head(UploadedFile $file): string
    {
        $stream = $file instanceof TemporaryUploadedFile ? $file->readStream() : @fopen((string) $file->getRealPath(), 'rb');

        if (! is_resource($stream)) {
            return '';
        }

        $head = (string) fread($stream, 8192);
        fclose($stream);

        return $head;
    }

    private static function encode(GdImage $image, int $quality): string
    {
        ob_start();

        try {
            imagewebp($image, null, $quality);

            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
