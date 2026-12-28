<?php

namespace Wirechat\Wirechat\Support;

/**
 * Removes what a JPEG, PNG or WebP file says besides its picture: camera, place,
 * time, comments and whatever was appended after it. The pixels are not encoded
 * again, the colour profile stays, and so does the orientation, without which
 * a photo would be shown on its side.
 */
class ImageMetadata
{
    private const string PNG = "\x89PNG\r\n\x1a\n";

    /** The chunks that draw a picture; whatever else a file holds may say something. */
    private const array PNG_KEPT = ['IHDR', 'PLTE', 'IDAT', 'IEND', 'tRNS', 'gAMA', 'cHRM', 'sRGB', 'iCCP', 'sBIT',
        'bKGD', 'pHYs', 'cICP', 'mDCv', 'cLLi', 'hIST', 'sPLT', 'acTL', 'fcTL', 'fdAT'];

    private const array WEBP_KEPT = ['VP8 ', 'VP8L', 'VP8X', 'ALPH', 'ANIM', 'ANMF', 'ICCP'];

    /** Null when the file is of another kind or cannot be read through: keep it then. */
    public static function stripped(string $bytes): ?string
    {
        return match (true) {
            str_starts_with($bytes, "\xFF\xD8") => self::jpeg($bytes),
            str_starts_with($bytes, self::PNG) => self::png($bytes),
            str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP' => self::webp($bytes),
            default => null,
        };
    }

    /** The EXIF orientation of a JPEG, PNG or WebP, 1 to 8; 1 when it states none. */
    public static function orientation(string $bytes): int
    {
        if (str_starts_with($bytes, self::PNG)) {
            for ($at = 8, $length = strlen($bytes); $at + 12 <= $length; $at += 12 + $size) {
                $size = self::number(substr($bytes, $at, 4), false);

                if (substr($bytes, $at + 4, 4) === 'eXIf') {
                    return self::tiffOrientation(substr($bytes, $at + 8, $size));
                }
            }

            return 1;
        }

        if (str_starts_with($bytes, 'RIFF')) {
            for ($at = 12, $length = strlen($bytes); $at + 8 <= $length; $at += 8 + $size + ($size & 1)) {
                $size = self::number(substr($bytes, $at + 4, 4), true);

                if (substr($bytes, $at, 4) === 'EXIF') {
                    $data = substr($bytes, $at + 8, $size);

                    return self::tiffOrientation(str_starts_with($data, "Exif\0\0") ? substr($data, 6) : $data);
                }
            }

            return 1;
        }

        if (! str_starts_with($bytes, "\xFF\xD8")) {
            return 1;
        }

        for ($at = 2, $length = strlen($bytes); $at + 4 <= $length && $bytes[$at] === "\xFF"; $at += 2 + $size) {
            $marker = ord($bytes[$at + 1]);
            $size = self::number(substr($bytes, $at + 2, 2), false);

            if ($marker === 0xDA || $size < 2) {
                break;
            }

            if ($marker === 0xE1 && substr($bytes, $at + 4, 6) === "Exif\0\0") {
                return self::tiffOrientation(substr($bytes, $at + 10, $size - 8));
            }
        }

        return 1;
    }

    private static function jpeg(string $bytes): ?string
    {
        $orientation = self::orientation($bytes);
        $length = strlen($bytes);
        $kept = '';
        $at = 2;

        while ($at + 2 <= $length) {
            if ($bytes[$at] !== "\xFF") {
                return null;
            }

            $marker = ord($bytes[$at + 1]);

            // Fill bytes before a marker.
            if ($marker === 0xFF) {
                $at++;

                continue;
            }

            if ($marker === 0xD9) {
                break;
            }

            // Markers without a length.
            if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD7)) {
                $kept .= substr($bytes, $at, 2);
                $at += 2;

                continue;
            }

            $size = self::number(substr($bytes, $at + 2, 2), false);

            if ($size < 2 || $at + 2 + $size > $length) {
                return null;
            }

            // Of the application segments only JFIF, the colour profile and Adobe's
            // colour transform say how to show the picture.
            $application = $marker >= 0xE0 && $marker <= 0xEF;

            if ($marker === 0xE0 && $size >= 16 && substr($bytes, $at + 4, 5) === "JFIF\0") {
                // Without the small copy of the picture it may carry.
                $kept .= "\xFF\xE0\x00\x10".substr($bytes, $at + 4, 12)."\0\0";
            } elseif (($marker === 0xEE && substr($bytes, $at + 4, 5) === 'Adobe')
                || ($marker === 0xE2 && substr($bytes, $at + 4, 12) === "ICC_PROFILE\0")
                || (! $application && $marker !== 0xFE)) {
                $kept .= substr($bytes, $at, 2 + $size);
            }

            $at += 2 + $size;

            if ($marker === 0xDA) {
                // The coded picture runs to the next marker that is not part of it.
                $end = preg_match('/\xFF[^\x00\xD0-\xD7\xFF]/', $bytes, $found, PREG_OFFSET_CAPTURE, $at) ? $found[0][1] : $length;
                $kept .= substr($bytes, $at, $end - $at);
                $at = $end;
            }
        }

        $exif = $orientation === 1 ? '' : "\xFF\xE1".pack('n', 34)."Exif\0\0".self::tiff($orientation);

        return "\xFF\xD8".$exif.$kept."\xFF\xD9";
    }

    private static function png(string $bytes): ?string
    {
        $kept = self::PNG;

        for ($at = 8, $length = strlen($bytes); $at + 12 <= $length; $at += 12 + $size) {
            $size = self::number(substr($bytes, $at, 4), false);
            $type = substr($bytes, $at + 4, 4);

            if ($at + 12 + $size > $length) {
                return null;
            }

            if ($type === 'eXIf') {
                $orientation = self::tiffOrientation(substr($bytes, $at + 8, $size));

                if ($orientation !== 1) {
                    $data = 'eXIf'.self::tiff($orientation);
                    $kept .= pack('N', strlen($data) - 4).$data.pack('N', crc32($data));
                }
            } elseif (in_array($type, self::PNG_KEPT, true)) {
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
        $chunks = [];
        $orientation = 1;

        // What follows the stated end is not part of the picture.
        $length = min(strlen($bytes), self::number(substr($bytes, 4, 4), true) + 8);

        for ($at = 12; $at + 8 <= $length; $at += 8 + $size + ($size & 1)) {
            $type = substr($bytes, $at, 4);
            $size = self::number(substr($bytes, $at + 4, 4), true);

            if ($at + 8 + $size > $length) {
                return null;
            }

            $data = substr($bytes, $at + 8, $size);

            if ($type === 'EXIF') {
                $orientation = self::tiffOrientation(str_starts_with($data, "Exif\0\0") ? substr($data, 6) : $data);
            } elseif (in_array($type, self::WEBP_KEPT, true)) {
                $chunks[] = [$type, $data];
            }
        }

        $body = 'WEBP';

        foreach ($chunks as [$type, $data]) {
            if ($type === 'VP8X' && $data !== '') {
                $data[0] = chr(ord($data[0]) & ~0x0C | ($orientation === 1 ? 0 : 0x08));
            }

            $body .= $type.pack('V', strlen($data)).$data.(strlen($data) & 1 ? "\0" : '');
        }

        if ($orientation !== 1) {
            $data = self::tiff($orientation);
            $body .= 'EXIF'.pack('V', strlen($data)).$data;
        }

        return 'RIFF'.pack('V', strlen($body)).$body;
    }

    /** An EXIF block that holds the orientation and nothing else. */
    private static function tiff(int $orientation): string
    {
        return "MM\0\x2A".pack('Nn', 8, 1).pack('nnNnn', 0x0112, 3, 1, $orientation, 0).pack('N', 0);
    }

    private static function tiffOrientation(string $tiff): int
    {
        $little = str_starts_with($tiff, 'II');

        if (! $little && ! str_starts_with($tiff, 'MM')) {
            return 1;
        }

        $directory = self::number(substr($tiff, 4, 4), $little);
        $entries = self::number(substr($tiff, $directory, 2), $little);

        for ($entry = 0; $entry < $entries && $directory + 14 + $entry * 12 <= strlen($tiff); $entry++) {
            $at = $directory + 2 + $entry * 12;

            if (self::number(substr($tiff, $at, 2), $little) === 0x0112) {
                $value = self::number(substr($tiff, $at + 8, 2), $little);

                return $value >= 1 && $value <= 8 ? $value : 1;
            }
        }

        return 1;
    }

    private static function number(string $bytes, bool $little): int
    {
        return (int) hexdec(bin2hex($little ? strrev($bytes) : $bytes));
    }
}
