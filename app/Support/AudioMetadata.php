<?php

namespace Wirechat\Wirechat\Support;

/**
 * Sound files that are no video container: MP3, AAC, FLAC, WAV, AIFF and Ogg.
 * All but Ogg are written again here from the parts that play, byte for byte:
 * tags, cover pictures and whatever else travels along are left behind. Ogg is
 * only checked here; VideoMetadata has ffmpeg write it again.
 *
 * A part is a string to write or a range [offset, length] of the source.
 */
class AudioMetadata
{
    /** Names that promise sound: content that is not recognised under one is refused. */
    private const array EXTENSIONS = [
        'mp3', 'mp2', 'aac', 'flac', 'wav', 'aif', 'aiff', 'aifc', 'ogg', 'oga', 'opus', 'spx', 'm4a', 'm4b', 'mka',
        'wma', 'amr', 'ape', 'wv', 'mpc', 'caf', 'dsf', 'dff', 'mid', 'midi', 'ra', 'ac3', 'dts', 'au', 'tta',
    ];

    /** The vendor line ffmpeg leaves in an Ogg comment header. */
    private const string VENDOR = '/\A(|ffmpeg|Lavf[0-9.]*)\z/';

    /**
     * 'mp3', 'aac', 'flac', 'wav', 'aiff' or 'ogg'; '' for tagged sound of
     * another kind; null when the content is none of these.
     */
    public static function kind(string $path): ?string
    {
        $file = @fopen($path, 'rb');

        if ($file === false) {
            return null;
        }

        try {
            $head = self::read($file, 0, 12);
            $form = substr($head, 8, 4);

            return match (true) {
                str_starts_with($head, 'OggS') => 'ogg',
                str_starts_with($head, 'fLaC') => 'flac',
                str_starts_with($head, 'RIFF') && $form === 'WAVE' => 'wav',
                str_starts_with($head, 'FORM') && ($form === 'AIFF' || $form === 'AIFC') => 'aiff',
                str_starts_with($head, 'ID3') => self::tagged($file),
                default => self::stream($file, self::afterZeros($file), (int) fstat($file)['size']),
            };
        } finally {
            fclose($file);
        }
    }

    /** Whether a name or type says this is sound. */
    public static function claimed(string $name, string $mime): bool
    {
        return str_starts_with($mime, 'audio/') || $mime === 'application/ogg'
            || in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::EXTENSIONS, true);
    }

    /** Whether the file holds nothing but what plays it. */
    public static function isClean(string $path, string $kind): bool
    {
        $file = @fopen($path, 'rb');

        if ($file === false) {
            return false;
        }

        try {
            $size = (int) fstat($file)['size'];

            if ($kind === 'ogg') {
                return self::oggClean($file, $size);
            }

            $parts = self::parts($file, $size, $kind);

            if ($parts === null) {
                return false;
            }

            $at = 0;

            foreach ($parts as $part) {
                if (is_string($part)) {
                    if (self::read($file, $at, strlen($part)) !== $part) {
                        return false;
                    }

                    $at += strlen($part);
                } elseif ($part[0] === $at) {
                    $at += $part[1];
                } else {
                    return false;
                }
            }

            return $at === $size;
        } finally {
            fclose($file);
        }
    }

    /** Writes the clean copy of a sound that is not Ogg. False when it cannot be read through. */
    public static function write(string $source, string $target, string $kind): bool
    {
        $file = @fopen($source, 'rb');

        if ($file === false) {
            return false;
        }

        $out = null;

        try {
            $parts = self::parts($file, (int) fstat($file)['size'], $kind);

            if ($parts === null || ($out = @fopen($target, 'wb')) === false) {
                return false;
            }

            foreach ($parts as $part) {
                $written = is_string($part)
                    ? fwrite($out, $part) === strlen($part)
                    : fseek($file, $part[0]) === 0 && stream_copy_to_stream($file, $out, $part[1]) === $part[1];

                if (! $written) {
                    return false;
                }
            }

            return true;
        } finally {
            fclose($file);

            if (is_resource($out)) {
                fclose($out);
            }
        }
    }

    /**
     * @param  resource  $file
     * @return list<string|array{int, int}>|null
     */
    private static function parts($file, int $size, string $kind): ?array
    {
        return match ($kind) {
            'mp3', 'aac' => self::frames($file, self::afterTags($file, 0), self::beforeTags($file, $size), $kind),
            'flac' => self::flac($file, $size),
            'wav' => self::chunks($file, $size, ['fmt ' => 1024, 'fact' => 64, 'data' => null], 'V', ['fmt ', 'data']),
            'aiff' => self::chunks($file, $size, ['FVER' => 4, 'COMM' => 1024, 'SSND' => null], 'N', ['COMM', 'SSND']),
            default => null,
        };
    }

    /** @param resource $file */
    private static function read($file, int $from, int $length): string
    {
        if ($length < 1 || $from < 0) {
            return '';
        }

        fseek($file, $from);

        return (string) fread($file, $length);
    }

    /** @param resource $file What an ID3 tag stands in front of. */
    private static function tagged($file): string
    {
        $from = self::afterTags($file, 0);

        if (self::read($file, $from, 4) === 'fLaC') {
            return 'flac';
        }

        $size = (int) fstat($file)['size'];
        // Padding or a few stray bytes may stand between the tag and the first frame.
        $block = self::read($file, $from, 65536);

        for ($at = 0; $at !== false; $at = strpos($block, "\xFF", $at + 1)) {
            $kind = self::stream($file, $from + $at, $size);

            if ($kind !== null) {
                return $kind;
            }
        }

        return '';
    }

    /** @param resource $file Past the zero bytes a bare stream may start with. */
    private static function afterZeros($file): int
    {
        $block = self::read($file, 0, 65536);

        return strlen($block) - strlen(ltrim($block, "\0"));
    }

    /** @param resource $file The kind of a bare frame stream: three frames in a row, or all there is. */
    private static function stream($file, int $from, int $size): ?string
    {
        foreach (['mp3', 'aac'] as $kind) {
            $at = $from;
            $signature = null;

            for ($found = 0; $found < 3; $found++) {
                $frame = self::frame($file, $at, $kind);

                if ($frame === null || ($signature !== null && $frame[1] !== $signature)) {
                    break;
                }

                [$length, $signature] = $frame;
                $at += $length;
            }

            if ($found === 3 || ($found > 0 && $at === self::beforeTags($file, $size))) {
                return $kind;
            }
        }

        return null;
    }

    /**
     * The length of the MPEG or ADTS frame at $at and what all frames of one
     * stream have in common.
     *
     * @param  resource  $file
     * @return array{int, string}|null
     */
    private static function frame($file, int $at, string $kind): ?array
    {
        $head = self::read($file, $at, $kind === 'aac' ? 7 : 4);

        if (strlen($head) < ($kind === 'aac' ? 7 : 4) || $head[0] !== "\xFF") {
            return null;
        }

        [$one, $two] = [ord($head[1]), ord($head[2])];

        if ($kind === 'aac') {
            $length = ((ord($head[3]) & 3) << 11) | (ord($head[4]) << 3) | (ord($head[5]) >> 5);

            return ($one & 0xF6) !== 0xF0 || $length < 7 ? null : [$length, chr($one).chr($two & 0xFC)];
        }

        $version = ($one >> 3) & 3;
        $layer = ($one >> 1) & 3;
        $index = $two >> 4;
        $rate = ($two >> 2) & 3;

        if (($one & 0xE0) !== 0xE0 || $version === 1 || $layer === 0 || $index === 0 || $index === 15 || $rate === 3) {
            return null;
        }

        $first = $version === 3;
        $rates = match ($layer) {
            3 => $first ? [32, 64, 96, 128, 160, 192, 224, 256, 288, 320, 352, 384, 416, 448] : [32, 48, 56, 64, 80, 96, 112, 128, 144, 160, 176, 192, 224, 256],
            2 => $first ? [32, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320, 384] : [8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160],
            default => $first ? [32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320] : [8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160],
        };
        $bitrate = 1000 * $rates[$index - 1];
        $samples = [3 => [44100, 48000, 32000], 2 => [22050, 24000, 16000], 0 => [11025, 12000, 8000]][$version][$rate];
        $padding = ($two >> 1) & 1;
        $length = $layer === 3
            ? (intdiv(12 * $bitrate, $samples) + $padding) * 4
            : intdiv(($layer === 1 && ! $first ? 72 : 144) * $bitrate, $samples) + $padding;

        return [$length, $version.'-'.$layer.'-'.$rate];
    }

    /** @param resource $file Past the ID3 tags that stand at $at. */
    private static function afterTags($file, int $at): int
    {
        while (strlen($head = self::read($file, $at, 10)) === 10 && str_starts_with($head, 'ID3')) {
            $at += 10 + self::syncsafe(substr($head, 6)) + ((ord($head[5]) & 0x10) !== 0 ? 10 : 0);
        }

        return $at;
    }

    /** @param resource $file Where the tags appended to the sound begin (ID3, APE, Lyrics3). */
    private static function beforeTags($file, int $end): int
    {
        while (true) {
            $tail = self::read($file, max(0, $end - 32), min(32, $end));
            $cut = match (true) {
                $end >= 128 && self::read($file, $end - 128, 3) === 'TAG' => 128,
                $end >= 227 && self::read($file, $end - 227, 4) === 'TAG+' => 227,
                strlen($tail) === 32 && str_starts_with($tail, 'APETAGEX') => self::little(substr($tail, 12, 4))
                    + ((self::little(substr($tail, 20, 4)) & 0x80000000) !== 0 ? 32 : 0),
                str_ends_with($tail, 'LYRICS200') => (int) substr($tail, -15, 6) + 15,
                substr($tail, -10, 3) === '3DI' => self::syncsafe(substr($tail, -4)) + 20,
                default => 0,
            };

            if ($cut < 1 || $cut > $end) {
                return $end;
            }

            $end -= $cut;
        }
    }

    /**
     * The whole frames between $from and $to. Null when too much of it is
     * something else: then it was not understood, and is refused.
     *
     * @param  resource  $file
     * @return list<array{int, int}>|null
     */
    private static function frames($file, int $from, int $to, string $kind): ?array
    {
        $parts = [];
        // The run of frames being read: [offset, length].
        $run = null;
        $signature = null;
        $dropped = 0;
        $allowed = max(65536, intdiv(max(0, $to - $from), 20));
        $fits = static function (int $at) use ($file, $to, $kind, &$signature): ?array {
            $frame = self::frame($file, $at, $kind);

            return $frame === null || $at + $frame[0] > $to || ($signature !== null && $frame[1] !== $signature) ? null : $frame;
        };

        for ($at = $from; $at < $to;) {
            $frame = $fits($at);

            // A frame counts only when another one, a tag, padding or the end
            // follows it: otherwise something else may lie inside its length.
            if ($frame !== null && $at + $frame[0] + 7 <= $to) {
                $then = self::read($file, $at + $frame[0], 4);
                $next = self::frame($file, $at + $frame[0], $kind);
                $frame = ($next !== null && $next[1] === $frame[1]) || $then === "\0\0\0\0" || str_starts_with($then, 'ID3') ? $frame : null;
            }

            if ($frame !== null) {
                [$length, $signature] = $frame;
                $run = $run === null ? [$at, $length] : [$run[0], $run[1] + $length];
                $at += $length;

                continue;
            }

            if ($run !== null) {
                $parts[] = $run;
                $run = null;
            }

            $tag = self::afterTags($file, $at);

            if ($tag > $at) {
                $at = $tag;

                continue;
            }

            $block = self::read($file, $at + 1, 8192);
            $next = strpos($block, "\xFF");
            $step = $next === false ? max(1, strlen($block)) : $next + 1;
            $step = min($step, $to - $at);
            $at += $step;
            $dropped += $step;

            if ($dropped > $allowed) {
                return null;
            }
        }

        if ($run !== null) {
            $parts[] = $run;
        }

        return $parts === [] ? null : $parts;
    }

    /**
     * The stream information, the seek table and the frames: no comments,
     * pictures, application blocks or padding.
     *
     * @param  resource  $file
     * @return list<string|array{int, int}>|null
     */
    private static function flac($file, int $size): ?array
    {
        $at = self::afterTags($file, 0);

        if (self::read($file, $at, 4) !== 'fLaC') {
            return null;
        }

        $at += 4;
        $kept = [];

        do {
            $head = self::read($file, $at, 4);

            if (strlen($head) < 4) {
                return null;
            }

            $type = ord($head[0]) & 0x7F;
            $length = (int) hexdec(bin2hex(substr($head, 1)));

            // The stream information comes first and has one size.
            if (($kept === [] && ($type !== 0 || $length !== 34)) || $at + 4 + $length > $size) {
                return null;
            }

            if ($type === 0 || ($type === 3 && $length % 18 === 0)) {
                $kept[] = [$type, substr($head, 1), [$at + 4, $length]];
            }

            $at += 4 + $length;
        } while ((ord($head[0]) & 0x80) === 0);

        $end = self::beforeTags($file, $size);
        $sync = self::read($file, $at, 2);

        if ($at >= $end || ($sync !== "\xFF\xF8" && $sync !== "\xFF\xF9")) {
            return null;
        }

        $parts = ['fLaC'];

        foreach ($kept as $index => [$type, $length, $range]) {
            $parts[] = chr($type | ($index === count($kept) - 1 ? 0x80 : 0)).$length;
            $parts[] = $range;
        }

        $parts[] = [$at, $end - $at];

        return $parts;
    }

    /**
     * A RIFF or AIFF file from its named chunks alone.
     *
     * @param  resource  $file
     * @param  array<string, int|null>  $keep  chunk name => largest size taken, null for any
     * @param  'V'|'N'  $order  how sizes are written
     * @param  list<string>  $needed
     * @return list<string|array{int, int}>|null
     */
    private static function chunks($file, int $size, array $keep, string $order, array $needed): ?array
    {
        $head = self::read($file, 0, 12);

        if (strlen($head) < 12) {
            return null;
        }

        $end = min($size, 8 + unpack($order, substr($head, 4, 4))[1]);
        $parts = [];
        $found = [];
        $total = 4;

        for ($at = 12; $at + 8 <= $end; $at += 8 + $length + ($length & 1)) {
            $chunk = self::read($file, $at, 8);
            $name = substr($chunk, 0, 4);
            $length = unpack($order, substr($chunk, 4))[1];

            if ($at + 8 + $length > $size) {
                return null;
            }

            if (! array_key_exists($name, $keep)) {
                continue;
            }

            if (in_array($name, $found, true) || ($keep[$name] !== null && $length > $keep[$name])) {
                return null;
            }

            $found[] = $name;
            array_push($parts, $chunk, [$at + 8, $length]);

            if (($length & 1) === 1) {
                $parts[] = "\0";
            }

            $total += 8 + $length + ($length & 1);
        }

        return array_diff($needed, $found) !== [] ? null
            : [substr($head, 0, 4).pack($order, $total).substr($head, 8), ...$parts];
    }

    /**
     * Ogg holds nothing else when it is whole pages of Vorbis, Opus, Speex or
     * FLAC whose comment headers are empty.
     *
     * @param  resource  $file
     */
    private static function oggClean($file, int $size): bool
    {
        $streams = [];

        for ($at = 0; $at < $size;) {
            $head = self::read($file, $at, 27);

            if (strlen($head) < 27 || ! str_starts_with($head, "OggS\0")) {
                return false;
            }

            $serial = substr($head, 14, 4);
            $segments = ord($head[26]);
            $table = self::read($file, $at + 27, $segments);
            $sizes = $segments === 0 ? [] : array_values((array) unpack('C*', $table));
            $length = array_sum($sizes);
            $data = self::read($file, $at + 27 + $segments, $length);

            if (strlen($table) !== $segments || strlen($data) !== $length) {
                return false;
            }

            // Beginning of a stream.
            if ((ord($head[5]) & 2) !== 0) {
                $streams[$serial] = ['codec' => '', 'count' => 0, 'packet' => '', 'open' => false];
            }

            if (! isset($streams[$serial])) {
                return false;
            }

            $stream = $streams[$serial];
            $from = 0;

            foreach ($sizes as $segment) {
                // The start of a packet is all that is looked at.
                if (strlen($stream['packet']) < 4096) {
                    $stream['packet'] .= substr($data, $from, $segment);
                }

                $from += $segment;
                $stream['open'] = $segment === 255;

                if (! $stream['open']) {
                    if (! self::oggPacket($stream['packet'], $stream['count'], $stream['codec'])) {
                        return false;
                    }

                    $stream['count']++;
                    $stream['packet'] = '';
                }
            }

            $streams[$serial] = $stream;
            $at += 27 + $segments + $length;
        }

        return $streams !== [] && array_all($streams, static fn (array $stream): bool => $stream['count'] >= 2 && ! $stream['open']);
    }

    private static function oggPacket(string $packet, int $index, string &$codec): bool
    {
        if ($index === 0) {
            $codec = match (true) {
                str_starts_with($packet, "\x01vorbis") => 'vorbis',
                str_starts_with($packet, 'OpusHead') => 'opus',
                str_starts_with($packet, "\x7FFLAC") => 'flac',
                str_starts_with($packet, 'Speex   ') => 'speex',
                default => '',
            };

            return $codec !== '';
        }

        if ($index > 1) {
            // Further FLAC header blocks may be pictures; its frames start with 0xFF.
            return $codec === 'flac' ? str_starts_with($packet, "\xFF")
                : ! str_starts_with($packet, 'OpusTags') && ! str_starts_with($packet, "\x03vorbis");
        }

        $prefix = match ($codec) {
            'vorbis' => "\x03vorbis",
            'opus' => 'OpusTags',
            'flac' => substr($packet, 0, 4),
            default => '',
        };
        $body = substr($packet, strlen($prefix));
        $length = self::little(substr($body, 0, 4));
        $vendor = substr($body, 4, $length);
        $rest = substr($body, 4 + $length);

        if (! str_starts_with($packet, $prefix) || ($codec === 'flac' && (ord($packet[0] ?? "\0") & 0x7F) !== 4)
            || strlen($vendor) !== $length || preg_match(self::VENDOR, $vendor) !== 1) {
            return false;
        }

        return match ($codec) {
            'vorbis' => $rest === "\0\0\0\0\x01",
            'opus' => str_starts_with($rest, "\0\0\0\0") && trim($rest, "\0") === '',
            default => $rest === "\0\0\0\0",
        };
    }

    private static function little(string $bytes): int
    {
        return strlen($bytes) === 4 ? unpack('V', $bytes)[1] : 0;
    }

    private static function syncsafe(string $bytes): int
    {
        $value = 0;

        foreach (str_split(substr($bytes, 0, 4)) as $byte) {
            $value = ($value << 7) | (ord($byte) & 0x7F);
        }

        return $value;
    }
}
