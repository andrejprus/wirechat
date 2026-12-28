<?php

namespace Wirechat\Wirechat\Support;

/**
 * Reads the containers of pictures as far as is needed to tell whether one is
 * whole and animated, and to cut an animation down to what draws it. Every
 * method returns null or false for what it cannot read through.
 */
class PictureContainer
{
    private const array PNG_PICTURE = ['IHDR', 'PLTE', 'tRNS', 'IDAT', 'IEND', 'acTL', 'fcTL', 'fdAT'];

    private const array WEBP_PICTURE = ['VP8 ', 'VP8L', 'VP8X', 'ALPH', 'ANIM', 'ANMF'];

    /** GD decodes a JPEG that breaks off and fills the rest with grey, so this is asked first. */
    public static function complete(string $bytes, string $type): bool
    {
        if ($type === 'image/jpeg') {
            for ($at = 2, $length = strlen($bytes); $at + 4 <= $length && $bytes[$at] === "\xFF"; $at += 2 + $size) {
                if ($bytes[$at + 1] === "\xDA") {
                    return strpos($bytes, "\xFF\xD9", $at) !== false;
                }

                // Fill bytes before a marker.
                $size = $bytes[$at + 1] === "\xFF" ? -1 : self::big($bytes, $at + 2, 2);
            }

            return false;
        }

        return match ($type) {
            'image/png' => ImageMetadata::stripped($bytes) !== null,
            'image/webp' => ImageMetadata::stripped($bytes) !== null && self::little($bytes, 4) + 8 <= strlen($bytes),
            'image/gif' => self::gif($bytes) !== null,
            default => true,
        };
    }

    public static function animated(string $bytes, string $type): bool
    {
        return match ($type) {
            'image/png' => str_contains(strstr($bytes, 'IDAT', true) ?: '', 'acTL'),
            'image/webp' => substr($bytes, 12, 4) === 'VP8X' && (ord($bytes[20] ?? "\0") & 0x02) !== 0,
            'image/gif' => (self::gif($bytes)[1] ?? 0) > 1,
            default => false,
        };
    }

    /** The animation with only what draws it: no text, time, place, profile or anything appended. */
    public static function cleaned(string $bytes, string $type): ?string
    {
        return match ($type) {
            'image/png' => self::png($bytes),
            'image/webp' => self::webp($bytes),
            'image/gif' => self::gif($bytes)[0] ?? null,
            default => null,
        };
    }

    private static function png(string $bytes): ?string
    {
        $kept = substr($bytes, 0, 8);

        for ($at = 8, $length = strlen($bytes); $at + 12 <= $length; $at += 12 + $size) {
            $size = self::big($bytes, $at, 4);
            $type = substr($bytes, $at + 4, 4);

            if ($at + 12 + $size > $length) {
                return null;
            }

            if (in_array($type, self::PNG_PICTURE, true)) {
                $kept .= substr($bytes, $at, 12 + $size);
            }

            if ($type === 'IEND') {
                return $kept;
            }
        }

        return null;
    }

    private static function webp(string $bytes): ?string
    {
        $end = self::little($bytes, 4) + 8;

        if (! str_starts_with($bytes, 'RIFF') || substr($bytes, 8, 4) !== 'WEBP' || $end > strlen($bytes)) {
            return null;
        }

        $chunks = self::chunks(substr($bytes, 12, $end - 12));

        return $chunks === null ? null : 'RIFF'.pack('V', strlen($chunks) + 4).'WEBP'.$chunks;
    }

    private static function chunks(string $body): ?string
    {
        $kept = '';

        for ($at = 0, $length = strlen($body); $at + 8 <= $length; $at += 8 + $size + ($size & 1)) {
            $type = substr($body, $at, 4);
            $size = self::little($body, $at + 4);

            if ($at + 8 + $size > $length) {
                return null;
            }

            if (! in_array($type, self::WEBP_PICTURE, true)) {
                continue;
            }

            $data = substr($body, $at + 8, $size);

            if ($type === 'VP8X' && $data !== '') {
                // The flags for a profile, EXIF and XMP.
                $data[0] = chr(ord($data[0]) & ~0x2C);
            } elseif ($type === 'ANMF') {
                $frames = self::chunks(substr($data, 16));

                if ($frames === null) {
                    return null;
                }

                $data = substr($data, 0, 16).$frames;
            }

            $kept .= $type.pack('V', strlen($data)).$data.(strlen($data) & 1 ? "\0" : '');
        }

        return $kept;
    }

    /** @return array{0: string, 1: int}|null the cleaned file and its number of frames */
    private static function gif(string $bytes): ?array
    {
        $length = strlen($bytes);

        if ($length < 14 || ! str_starts_with($bytes, 'GIF8')) {
            return null;
        }

        $flags = ord($bytes[10]);
        $at = 13 + ($flags & 0x80 ? 3 * (2 << ($flags & 7)) : 0);
        $kept = substr($bytes, 0, $at);
        $frames = 0;

        while ($at < $length) {
            $block = $bytes[$at];

            if ($block === ';') {
                return [$kept.';', $frames];
            }

            $start = $at;

            if ($block === '!' && $at + 2 < $length) {
                $label = ord($bytes[$at + 1]);
                // Frame timing, and the application block that says how often to loop.
                $needed = $label === 0xF9 || ($label === 0xFF && in_array(substr($bytes, $at + 3, 11), ['NETSCAPE2.0', 'ANIMEXTS1.0'], true));
                $at += 2;
            } elseif ($block === ',' && $at + 10 < $length) {
                $local = ord($bytes[$at + 9]);
                $needed = true;
                $frames++;
                // The descriptor, its colour table and the code size.
                $at += 11 + ($local & 0x80 ? 3 * (2 << ($local & 7)) : 0);
            } else {
                return null;
            }

            while ($at < $length && ($size = ord($bytes[$at])) !== 0) {
                $at += $size + 1;
            }

            if ($at >= $length) {
                return null;
            }

            $at++;

            if ($needed) {
                $kept .= substr($bytes, $start, $at - $start);
            }
        }

        return null;
    }

    private static function big(string $bytes, int $at, int $length): int
    {
        return (int) hexdec(bin2hex(substr($bytes, $at, $length)));
    }

    private static function little(string $bytes, int $at): int
    {
        return (int) hexdec(bin2hex(strrev(substr($bytes, $at, 4))));
    }
}
