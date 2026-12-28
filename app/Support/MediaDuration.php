<?php

namespace Wirechat\Wirechat\Support;

use Symfony\Component\Process\Process;
use Throwable;

/**
 * The length of a sound or video file in whole seconds. MP3, WAV, Ogg, FLAC and
 * MP4 are read here, because a web server's PATH often has no ffprobe; ffprobe,
 * where there is one, answers for the rest (WebM, for one).
 */
class MediaDuration
{
    /** The containers ffprobe may take a file for: none of those that name further files. */
    public const string PROBED = 'mov,mp4,m4a,3gp,3g2,mj2,matroska,webm,avi,ogg,mp3,wav,flac,aac,aiff';

    public static function probe(string|false|null $path): ?int
    {
        if (! is_string($path) || $path === '' || ! is_file($path)) {
            return null;
        }

        try {
            $seconds = self::parse($path) ?? self::ffprobe($path);
        } catch (Throwable) {
            return null;
        }

        return $seconds === null || $seconds <= 0 ? null : max(1, (int) round($seconds));
    }

    /** "0:07" or "75:03", as the players write it. */
    public static function label(int $seconds): string
    {
        return sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    private static function parse(string $path): ?float
    {
        $file = fopen($path, 'rb');

        if ($file === false) {
            return null;
        }

        try {
            $size = (int) filesize($path);
            $head = (string) fread($file, 12);

            return match (true) {
                strlen($head) < 12 => null,
                str_starts_with($head, 'RIFF') && substr($head, 8) === 'WAVE' => self::wav($file, $size),
                str_starts_with($head, 'OggS') => self::ogg($file, $size),
                str_starts_with($head, 'fLaC') => self::flac($file),
                substr($head, 4, 4) === 'ftyp' => self::mp4($file, $size),
                str_starts_with($head, 'ID3') || (ord($head[0]) === 0xFF && (ord($head[1]) & 0xE6) === 0xE2) => self::mp3($file, $size),
                default => null,
            };
        } finally {
            fclose($file);
        }
    }

    /** @param resource $file */
    private static function read($file, int $at, int $length): string
    {
        return fseek($file, $at) === 0 ? (string) fread($file, $length) : '';
    }

    private static function number(string $bytes, string $format): ?int
    {
        $value = strlen($bytes) >= ($format === 'J' || $format === 'P' ? 8 : 4) ? unpack($format, $bytes) : false;

        return $value === false ? null : (int) $value[1];
    }

    /** @param resource $file */
    private static function wav($file, int $size): ?float
    {
        $rate = null;

        for ($at = 12; $at + 8 <= $size; $at += 8 + $length + ($length & 1)) {
            $header = self::read($file, $at, 8);
            $length = (int) self::number(substr($header, 4), 'V');

            if (str_starts_with($header, 'fmt ')) {
                $rate = self::number(self::read($file, $at + 16, 4), 'V');
            } elseif (str_starts_with($header, 'data')) {
                return $rate ? min($length, $size - $at - 8) / $rate : null;
            }
        }

        return null;
    }

    /** Vorbis and Opus: the position of the last page, over the rate. */
    private static function ogg($file, int $size): ?float
    {
        $first = self::read($file, 0, 128);
        $opus = strpos($first, 'OpusHead');
        $vorbis = strpos($first, "\x01vorbis");

        [$rate, $skip] = match (true) {
            $opus !== false => [48000, (int) (unpack('v', substr($first, $opus + 10, 2))[1] ?? 0)],
            $vorbis !== false => [(int) self::number(substr($first, $vorbis + 12, 4), 'V'), 0],
            default => [0, 0],
        };

        $tail = self::read($file, max(0, $size - 70000), 70000);
        $last = strrpos($tail, 'OggS');
        $position = $last === false ? null : self::number(substr($tail, $last + 6, 8), 'P');

        return $rate > 0 && $position > $skip ? ($position - $skip) / $rate : null;
    }

    private static function flac($file): ?float
    {
        // STREAMINFO: 20 bits of rate and 36 bits of samples after the frame sizes.
        $bits = self::number(self::read($file, 18, 8), 'J');
        $rate = $bits === null ? 0 : ($bits >> 44) & 0xFFFFF;

        return $rate > 0 ? ($bits & 0xFFFFFFFFF) / $rate : null;
    }

    /** The movie header, `moov` then `mvhd`. A fragmented recording states 0 there. */
    private static function mp4($file, int $size): ?float
    {
        $at = 0;
        $end = $size;

        for ($boxes = 0; $boxes < 1000 && $at + 8 <= $end; $boxes++) {
            $header = self::read($file, $at, 16);
            $length = (int) self::number($header, 'N');
            $start = 8;

            if ($length === 1) {
                $length = (int) self::number(substr($header, 8), 'J');
                $start = 16;
            } elseif ($length === 0) {
                $length = $end - $at;
            }

            if ($length < $start) {
                return null;
            }

            $type = substr($header, 4, 4);

            if ($type === 'moov') {
                $end = $at + $length;
                $at += $start;

                continue;
            }

            if ($type === 'mvhd') {
                $body = self::read($file, $at + $start, 32);
                $long = ($body[0] ?? "\0") === "\x01";
                $scale = self::number(substr($body, $long ? 20 : 12, 4), 'N');
                $duration = self::number(substr($body, $long ? 24 : 16, $long ? 8 : 4), $long ? 'J' : 'N');

                return $scale && $duration ? $duration / $scale : null;
            }

            $at += $length;
        }

        return null;
    }

    /** Counted frame by frame, unless the first frame says how many there are. */
    private static function mp3($file, int $size): ?float
    {
        $at = 0;
        $tag = self::read($file, 0, 10);

        if (str_starts_with($tag, 'ID3')) {
            $at = 10 + (ord($tag[6]) << 21 | ord($tag[7]) << 14 | ord($tag[8]) << 7 | ord($tag[9])) + ((ord($tag[5]) & 0x10) !== 0 ? 10 : 0);
        }

        $seconds = 0.0;
        $frames = 0;
        $data = '';
        $from = 0;
        $lost = 0;

        while ($at + 4 <= $size && $lost < 65536) {
            if ($at < $from || $at + 200 > $from + strlen($data)) {
                $from = $at;
                $data = self::read($file, $at, 262144);
            }

            $frame = self::frame(substr($data, $at - $from, 4));

            if ($frame === null) {
                $at++;
                $lost++;

                continue;
            }

            [$length, $samples, $rate, $side] = $frame;

            if ($frames === 0) {
                $xing = substr($data, $at - $from + 4 + $side, 12);

                if ((str_starts_with($xing, 'Xing') || str_starts_with($xing, 'Info')) && (ord($xing[7] ?? "\0") & 1) !== 0) {
                    $count = self::number(substr($xing, 8, 4), 'N');

                    if ($count) {
                        return $count * $samples / $rate;
                    }
                }
            }

            $seconds += $samples / $rate;
            $frames++;
            $at += $length;
            $lost = 0;
        }

        // Stray bytes that look like a header are not a sound.
        return $frames > 2 ? $seconds : null;
    }

    /** @return array{int, int, int, int}|null length, samples, rate and side information of a Layer III frame */
    private static function frame(string $header): ?array
    {
        if (strlen($header) < 4 || ord($header[0]) !== 0xFF || (ord($header[1]) & 0xE0) !== 0xE0) {
            return null;
        }

        $version = (ord($header[1]) >> 3) & 3;
        $layer = (ord($header[1]) >> 1) & 3;
        $bits = ord($header[2]) >> 4;
        $sampling = (ord($header[2]) >> 2) & 3;

        if ($version === 1 || $layer !== 1 || $bits === 0 || $bits === 15 || $sampling === 3) {
            return null;
        }

        $full = $version === 3;
        $bitrate = ($full
            ? [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320]
            : [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160])[$bits] * 1000;
        $rate = [44100, 48000, 32000][$sampling] >> ($full ? 0 : ($version === 2 ? 1 : 2));
        $mono = (ord($header[3]) >> 6) === 3;

        return [
            intdiv(($full ? 144 : 72) * $bitrate, $rate) + ((ord($header[2]) >> 1) & 1),
            $full ? 1152 : 576,
            $rate,
            $full ? ($mono ? 17 : 32) : ($mono ? 9 : 17),
        ];
    }

    private static function ffprobe(string $path): ?float
    {
        $ffprobe = MediaOptimizer::binary('ffprobe');

        if (! is_string($ffprobe) || $ffprobe === '') {
            return null;
        }

        // An upload is not to make ffprobe open other files or addresses.
        $probe = [$ffprobe, '-v', 'error', '-protocol_whitelist', 'file', '-format_whitelist', self::PROBED];

        return self::last([...$probe, '-show_entries', 'format=duration', '-of', 'csv=p=0', $path])
            // A recorder's WebM states no length: its last packet tells.
            ?? self::last([...$probe, '-show_entries', 'packet=pts_time', '-of', 'csv=p=0', $path]);
    }

    /**
     * The last number of the output.
     *
     * @param  list<string>  $command
     */
    private static function last(array $command): ?float
    {
        $process = new Process($command);
        $process->setTimeout(5);
        $process->run();

        if (! $process->isSuccessful()) {
            return null;
        }

        foreach (array_reverse(preg_split('/\R/', trim($process->getOutput())) ?: []) as $line) {
            $value = rtrim(trim($line), ',');

            if (is_numeric($value) && (float) $value > 0) {
                return (float) $value;
            }
        }

        return null;
    }
}
