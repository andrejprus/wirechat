<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Takes place, time, device, chapters, data tracks and cover pictures out of
 * videos and the audio kept in the same containers (MP4, M4A, MOV, 3GP, WebM,
 * Matroska, AVI). Picture and sound are copied, never encoded again. A video
 * that cannot be cleaned is refused: without ffmpeg that is every one of them.
 */
class VideoMetadata
{
    private const array MUXERS = ['mp4', 'mov', '3gp', 'ipod', 'webm', 'matroska', 'avi'];

    private const string INPUTS = 'mov,mp4,m4a,3gp,3g2,mj2,matroska,webm,avi';

    /** Brands of the ISO container that are pictures, not films. */
    public const array PICTURE_BRANDS = ['heic', 'heix', 'heim', 'heis', 'hevc', 'hevx', 'mif1', 'msf1', 'avif', 'avis', 'crx '];

    private const array STREAM_TAGS = ['language', 'handler_name', 'vendor_id', 'encoder', 'duration', 'alpha_mode'];

    private const array HANDLER_NAMES = ['', 'VideoHandler', 'SoundHandler', 'DataHandler'];

    /**
     * How ffmpeg writes this file again: one of MUXERS, '' for a video of a kind
     * that cannot be cleaned, null for what is no video or such container.
     */
    public static function format(string $path): ?string
    {
        $head = (string) @file_get_contents($path, length: 4096);
        $box = substr($head, 4, 4);

        if ($box === 'ftyp') {
            $brand = substr($head, 8, 4);

            return match (true) {
                in_array($brand, self::PICTURE_BRANDS, true) => null,
                str_starts_with($brand, '3g') => '3gp',
                str_starts_with($brand, 'M4A') || str_starts_with($brand, 'M4B') => 'ipod',
                $brand === 'qt  ' => 'mov',
                default => 'mp4',
            };
        }

        return match (true) {
            in_array($box, ['moov', 'mdat', 'wide'], true) => 'mov',
            str_starts_with($head, "\x1A\x45\xDF\xA3") => str_contains(substr($head, 0, 64), 'webm') ? 'webm' : 'matroska',
            str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'AVI ' => 'avi',
            $head !== '' && str_starts_with((string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($head), 'video/') => '',
            default => null,
        };
    }

    /** Whether the file says nothing but what plays it. False for what cannot be read through. */
    public static function isClean(string $path): bool
    {
        return match (self::format($path)) {
            null => true,
            '' => false,
            'webm', 'matroska', 'avi' => self::probedClean($path),
            default => self::boxesClean($path),
        };
    }

    /** Writes the clean copy of $source to $target. False when that cannot be done. */
    public static function clean(string $source, string $target, int $timeout = 120): bool
    {
        $muxer = self::format($source);
        $ffmpeg = MediaOptimizer::binary('ffmpeg');

        if ($ffmpeg === null || ! in_array($muxer, self::MUXERS, true)) {
            return false;
        }

        $isobmff = in_array($muxer, ['mp4', 'mov', '3gp', 'ipod'], true);
        $run = static function (string ...$maps) use ($ffmpeg, $source, $target, $muxer, $isobmff, $timeout): ?Throwable {
            $process = new Process([
                $ffmpeg, '-nostdin', '-y', '-v', 'error',
                // An upload is not to make ffmpeg open other files or addresses.
                '-protocol_whitelist', 'file', '-format_whitelist', self::INPUTS, '-ignore_unknown',
                '-i', $source,
                // Film and sound only: no data or subtitle tracks, attachments or cover pictures.
                ...$maps, '-c', 'copy', '-map_metadata', '-1', '-map_chapters', '-1',
                '-fflags', '+bitexact', '-flags:v', '+bitexact', '-flags:a', '+bitexact',
                ...($isobmff ? ['-write_tmcd', '0', '-empty_hdlr_name', '1', '-movflags', '+faststart'] : []),
                '-f', $muxer, $target,
            ]);
            $process->setTimeout($timeout);

            try {
                $process->mustRun();

                return null;
            } catch (Throwable $failure) {
                return $failure;
            }
        };

        // Some phones add a second sound track that cannot be copied: the first one is kept then.
        $failure = $run('-map', '0:V?', '-map', '0:a?');
        $failure = $failure === null ? null : $run('-map', '0:V?', '-map', '0:a:0?');

        if ($failure !== null) {
            report($failure);

            return false;
        }

        $before = MediaDuration::probe($source);
        $after = MediaDuration::probe($target);

        clearstatcache(true, $target);

        return is_file($target) && filesize($target) > 0 && self::isClean($target)
            && ($before === null || $after === null || $after >= $before - max(1, $before * 0.05));
    }

    /**
     * A clean copy of an upload in $directory, which the caller deletes. Null
     * when the upload is no video or audio container, false when it has to be
     * refused.
     */
    public static function cleanedUpload(UploadedFile $upload, string $directory): string|false|null
    {
        File::ensureDirectoryExists($directory);
        $source = $directory.'/'.Str::random(16);
        $stream = $upload instanceof TemporaryUploadedFile ? $upload->readStream() : fopen($upload->getRealPath(), 'rb');

        if (! is_resource($stream) || file_put_contents($source, $stream) === false) {
            return false;
        }

        fclose($stream);

        if (self::format($source) === null) {
            File::delete($source);

            return null;
        }

        $target = $source.'.clean';
        $done = self::clean($source, $target);
        File::delete($source);

        return $done ? $target : false;
    }

    /** A new, empty place for the copies of one request. */
    public static function workspace(): string
    {
        return storage_path('framework/cache/media-'.Str::random(16));
    }

    private static function probedClean(string $path): bool
    {
        $ffprobe = MediaOptimizer::binary('ffprobe');

        if ($ffprobe === null) {
            return false;
        }

        $process = new Process([
            $ffprobe, '-v', 'error', '-protocol_whitelist', 'file', '-format_whitelist', self::INPUTS,
            '-show_entries', 'format_tags:stream=codec_type:stream_tags:stream_disposition=attached_pic:chapter=id',
            '-of', 'json', $path,
        ]);
        $process->setTimeout(60);
        $process->run();
        $found = json_decode($process->getOutput(), true);

        if (! $process->isSuccessful() || ! is_array($found) || empty($found['streams']) || ! empty($found['chapters'])) {
            return false;
        }

        $tags = static fn (array $of): array => array_map(strtolower(...), array_keys($of['tags'] ?? []));

        return array_diff($tags($found['format'] ?? []), ['encoder']) === []
            && array_all($found['streams'], static fn (array $stream): bool => in_array($stream['codec_type'] ?? '', ['video', 'audio'], true)
                && empty($stream['disposition']['attached_pic']) && array_diff($tags($stream), self::STREAM_TAGS) === []);
    }

    private static function boxesClean(string $path): bool
    {
        $file = @fopen($path, 'rb');

        if ($file === false) {
            return false;
        }

        try {
            return self::walk($file, 0, (int) fstat($file)['size'], '');
        } finally {
            fclose($file);
        }
    }

    /** @param resource $file */
    private static function walk($file, int $from, int $to, string $parent): bool
    {
        for ($at = $from; $at + 8 <= $to; $at += $size) {
            fseek($file, $at);
            $header = (string) fread($file, 16);
            $size = self::number(substr($header, 0, 4));
            $type = substr($header, 4, 4);
            $skip = 8;

            if ($size === 1) {
                $size = self::number(substr($header, 8, 8));
                $skip = 16;
            } elseif ($size === 0) {
                // QuickTime ends a list of user data with four zero bytes.
                if ($type === '') {
                    break;
                }

                $size = $to - $at;
            }

            if ($size < $skip || $at + $size > $to) {
                return false;
            }

            if (! self::boxClean($file, $type, $parent, $at + $skip, $size - $skip)) {
                return false;
            }
        }

        // Nothing may be appended after the last box.
        return $at === $to || ($parent !== '' && $to - $at < 8);
    }

    /** @param resource $file */
    private static function boxClean($file, string $type, string $parent, int $from, int $length): bool
    {
        $read = static function (int $bytes) use ($file, $from, $length): string {
            fseek($file, $from);

            return $bytes < 1 || $length < 1 ? '' : (string) fread($file, min($bytes, $length));
        };

        // Lists that may hold only what is named here.
        $allowed = match ($parent) {
            '' => ['ftyp', 'moov', 'mdat', 'wide', 'free', 'skip'],
            'udta' => ['meta'],
            'meta' => ['hdlr', 'ilst', 'free'],
            'ilst' => ["\xA9too"],
            default => null,
        };

        if (($allowed !== null && ! in_array($type, $allowed, true)) || in_array($type, ['uuid', 'XMP_'], true)) {
            return false;
        }

        if (in_array($type, ['free', 'skip'], true)) {
            return $length <= 65536 && trim($read($length), "\0") === '';
        }

        if (in_array($type, ['mvhd', 'tkhd', 'mdhd'], true)) {
            $head = $read(20);
            // Times of making and of change, four or eight bytes each.
            $times = substr($head, 4, ($head[0] ?? "\0") === "\x01" ? 16 : 8);

            return trim($times, "\0") === '';
        }

        if ($type === 'hdlr' && $parent !== 'meta') {
            $data = $read(256);
            $name = (string) preg_replace('/[^A-Za-z0-9]/', '', substr($data, 24));

            return in_array($name, self::HANDLER_NAMES, true)
                && ($parent !== 'mdia' || in_array(substr($data, 8, 4), ['vide', 'soun'], true));
        }

        if ($type === 'meta') {
            // MP4 puts a version before the list, QuickTime does not.
            $offset = $read(4) === "\0\0\0\0" ? 4 : 0;

            return self::walk($file, $from + $offset, $from + $length, 'meta');
        }

        if (in_array($type, ['moov', 'trak', 'mdia', 'minf', 'udta', 'ilst'], true)) {
            return self::walk($file, $from, $from + $length, $type);
        }

        return true;
    }

    private static function number(string $bytes): int
    {
        return (int) hexdec(bin2hex($bytes));
    }
}
