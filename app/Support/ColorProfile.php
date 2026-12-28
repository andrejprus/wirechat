<?php

namespace Wirechat\Wirechat\Support;

use GdImage;

/**
 * GD ignores embedded colour profiles. So that colours do not shift when the
 * profile is removed, pixels of a matrix profile (Display P3, Adobe RGB) are
 * taken to sRGB here. Profiles of other kinds (lookup tables, CMYK, grey) are
 * not converted.
 */
class ColorProfile
{
    /** XYZ under D50, as profiles state it, to linear sRGB. */
    private const array TO_SRGB = [
        [3.1338561, -1.6168667, -0.4906146],
        [-0.9787684, 1.9161415, 0.0334540],
        [0.0719453, -0.2289914, 1.4052427],
    ];

    /** The profile a JPEG, PNG or WebP carries, or null. */
    public static function of(string $bytes): ?string
    {
        if (str_starts_with($bytes, "\xFF\xD8")) {
            $parts = [];

            for ($at = 2, $length = strlen($bytes); $at + 4 <= $length && $bytes[$at] === "\xFF"; $at += 2 + $size) {
                $size = self::number($bytes, $at + 2, 2);

                if ($bytes[$at + 1] === "\xDA" || $size < 2) {
                    break;
                }

                if ($bytes[$at + 1] === "\xE2" && substr($bytes, $at + 4, 12) === "ICC_PROFILE\0") {
                    $parts[ord($bytes[$at + 16])] = substr($bytes, $at + 18, $size - 16);
                }
            }

            ksort($parts);

            return $parts === [] ? null : implode('', $parts);
        }

        if (str_starts_with($bytes, "\x89PNG")) {
            for ($at = 8, $length = strlen($bytes); $at + 12 <= $length; $at += 12 + $size) {
                $size = self::number($bytes, $at, 4);

                if (substr($bytes, $at + 4, 4) === 'iCCP') {
                    $data = substr($bytes, $at + 8, $size);
                    $name = strpos($data, "\0");
                    $profile = $name === false ? false : @gzuncompress(substr($data, $name + 2), 4 * 1024 * 1024);

                    return $profile === false ? null : $profile;
                }
            }

            return null;
        }

        for ($at = 12, $length = strlen($bytes); str_starts_with($bytes, 'RIFF') && $at + 8 <= $length; $at += 8 + $size + ($size & 1)) {
            $size = self::number(strrev(substr($bytes, $at + 4, 4)), 0, 4);

            if (substr($bytes, $at, 4) === 'ICCP') {
                return substr($bytes, $at + 8, $size);
            }
        }

        return null;
    }

    /** Takes the pixels of a truecolour image from the profile to sRGB, keeping alpha. */
    public static function toSrgb(GdImage $image, string $profile): void
    {
        if (substr($profile, 16, 4) !== 'RGB ' || substr($profile, 20, 4) !== 'XYZ ') {
            return;
        }

        $tags = [];

        for ($entry = 0, $count = min(self::number($profile, 128, 4), 100); $entry < $count; $entry++) {
            $at = 132 + $entry * 12;
            $tags[substr($profile, $at, 4)] = substr($profile, self::number($profile, $at + 4, 4), self::number($profile, $at + 8, 4));
        }

        $columns = [];
        $linear = [];

        foreach (['r', 'g', 'b'] as $channel) {
            $xyz = $tags[$channel.'XYZ'] ?? '';
            $curve = self::curve($tags[$channel.'TRC'] ?? '');

            if (strlen($xyz) < 20 || $curve === null) {
                return;
            }

            $columns[] = [self::fixed($xyz, 8), self::fixed($xyz, 12), self::fixed($xyz, 16)];
            $linear[] = array_map($curve, array_map(static fn (int $value): float => $value / 255, range(0, 255)));
        }

        $matrix = [];

        foreach (self::TO_SRGB as $row) {
            $matrix[] = array_map(static fn (array $column): float => $row[0] * $column[0] + $row[1] * $column[1] + $row[2] * $column[2], $columns);
        }

        $encoded = [];

        for ($step = 0; $step <= 4095; $step++) {
            $value = $step / 4095;
            $encoded[] = (int) round(255 * ($value <= 0.0031308 ? $value * 12.92 : 1.055 * $value ** (1 / 2.4) - 0.055));
        }

        if (self::unchanged($matrix, $linear, $encoded)) {
            return;
        }

        [[$a, $b, $c], [$d, $e, $f], [$g, $h, $i]] = $matrix;
        [$reds, $greens, $blues] = $linear;
        imagealphablending($image, false);

        for ($y = 0, $height = imagesy($image), $width = imagesx($image); $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $pixel = imagecolorat($image, $x, $y);
                $red = $reds[($pixel >> 16) & 0xFF];
                $green = $greens[($pixel >> 8) & 0xFF];
                $blue = $blues[$pixel & 0xFF];
                $r = $a * $red + $b * $green + $c * $blue;
                $gr = $d * $red + $e * $green + $f * $blue;
                $bl = $g * $red + $h * $green + $i * $blue;

                imagesetpixel($image, $x, $y, ($pixel & 0x7F000000)
                    | ($encoded[$r <= 0 ? 0 : ($r >= 1 ? 4095 : (int) ($r * 4095 + 0.5))] << 16)
                    | ($encoded[$gr <= 0 ? 0 : ($gr >= 1 ? 4095 : (int) ($gr * 4095 + 0.5))] << 8)
                    | $encoded[$bl <= 0 ? 0 : ($bl >= 1 ? 4095 : (int) ($bl * 4095 + 0.5))]);
            }
        }
    }

    /** Whether this is sRGB for all purposes, so that no pixel needs touching. */
    private static function unchanged(array $matrix, array $linear, array $encoded): bool
    {
        foreach ([[255, 0, 0], [0, 255, 0], [0, 0, 255], [128, 128, 128], [64, 160, 224]] as $sample) {
            foreach ($matrix as $row => $weights) {
                $value = $weights[0] * $linear[0][$sample[0]] + $weights[1] * $linear[1][$sample[1]] + $weights[2] * $linear[2][$sample[2]];

                if (abs($encoded[(int) round(max(0, min(1, $value)) * 4095)] - $sample[$row]) > 2) {
                    return false;
                }
            }
        }

        return true;
    }

    /** The tone curve of a `curv` or `para` tag, from encoded to linear. */
    private static function curve(string $tag): ?\Closure
    {
        if (str_starts_with($tag, 'curv')) {
            $count = self::number($tag, 8, 4);

            if ($count < 2) {
                $gamma = $count === 0 ? 1.0 : self::number($tag, 12, 2) / 256;

                return static fn (float $value): float => $value ** $gamma;
            }

            if (strlen($tag) < 12 + 2 * $count) {
                return null;
            }

            return static function (float $value) use ($tag, $count): float {
                $at = $value * ($count - 1);
                $low = (int) $at;
                $first = self::number($tag, 12 + 2 * $low, 2);
                $next = self::number($tag, 12 + 2 * min($low + 1, $count - 1), 2);

                return ($first + ($next - $first) * ($at - $low)) / 65535;
            };
        }

        $kind = self::number($tag, 8, 2);

        if (! str_starts_with($tag, 'para') || $kind > 4 || strlen($tag) < 12 + 4 * [1, 3, 4, 5, 7][$kind]) {
            return null;
        }

        $p = array_map(static fn (int $index): float => self::fixed($tag, 12 + 4 * $index), range(0, [1, 3, 4, 5, 7][$kind] - 1));
        [$g, $a, $b, $c, $d, $e, $f] = $p + [1 => 1.0, 2 => 0.0, 3 => 0.0, 4 => 0.0, 5 => 0.0, 6 => 0.0];

        return static fn (float $value): float => match (true) {
            $kind === 0 => $value ** $g,
            $kind === 1 => $a * $value + $b >= 0 ? ($a * $value + $b) ** $g : 0.0,
            $kind === 2 => $a * $value + $b >= 0 ? ($a * $value + $b) ** $g + $c : $c,
            $kind === 3 => $value >= $d ? max(0, $a * $value + $b) ** $g : $c * $value,
            default => $value >= $d ? max(0, $a * $value + $b) ** $g + $e : $c * $value + $f,
        };
    }

    /** A signed 16.16 number. */
    private static function fixed(string $bytes, int $at): float
    {
        $value = self::number($bytes, $at, 4);

        return ($value >= 0x80000000 ? $value - 0x100000000 : $value) / 65536;
    }

    private static function number(string $bytes, int $at, int $length): int
    {
        return (int) hexdec(bin2hex(substr($bytes, $at, $length)));
    }
}
