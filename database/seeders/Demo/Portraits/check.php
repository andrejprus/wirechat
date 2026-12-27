<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Portraits;

use finfo;
use GdImage;
use RuntimeException;
use UnexpectedValueException;

function ensure(bool $condition, string $reason): void
{
    if (! $condition) {
        throw new UnexpectedValueException($reason);
    }
}

/**
 * Compare the luminance of small previews to catch resized or re-encoded copies.
 * The separate visual review checks face variety and circular framing.
 */
function preview(GdImage $photo): array
{
    $grid = imagecreatetruecolor(16, 16);
    imagecopyresampled($grid, $photo, 0, 0, 0, 0, 16, 16, imagesx($photo), imagesy($photo));
    $values = [];
    for ($y = 0; $y < 16; $y++) {
        for ($x = 0; $x < 16; $x++) {
            $rgb = imagecolorat($grid, $x, $y);
            $values[] = (3 * ($rgb >> 16) + 6 * (($rgb >> 8) & 255) + ($rgb & 255)) / 10;
        }
    }

    return $values;
}

function assertDistinct(array $seen, array $candidate, string $file): void
{
    foreach ($seen as $other => $previous) {
        $difference = 0;
        foreach ($candidate as $i => $value) {
            $difference += abs($previous[$i] - $value);
        }

        ensure($difference / count($candidate) > 8, "Similar portraits $other and $file");
    }
}

function checkPortraits(array $manifest): void
{
    $names = array_map(fn (int $id) => sprintf('%03d.jpg', $id), range(1, 100));
    $files = array_diff(scandir(__DIR__), ['.', '..', '.DS_Store', 'README.md', 'check.php', 'manifest.json']);
    ensure(array_values($files) === $names, 'Unexpected or missing portrait files');
    ensure(count($manifest) === count($names), 'Invalid portrait count');
    $reader = new finfo(FILEINFO_MIME_TYPE);
    $hashes = $previews = $sources = [];
    foreach ($names as $file) {
        $path = __DIR__.'/'.$file;
        $record = $manifest[$file] ?? null;
        ensure(is_array($record) && is_file($path) && ! is_link($path), "Missing or linked entry $file");
        foreach (['source', 'permission'] as $field) {
            ensure(is_string($record[$field] ?? null) && trim($record[$field]) !== '', "Missing $field for $file");
        }
        ensure(! isset($sources[$record['source']]), "Reused source for $file");
        $sources[$record['source']] = true;

        $bytes = file_get_contents($path);
        $hash = hash('sha256', $bytes);
        ensure($hash === ($record['sha256'] ?? null), "Integrity check failed for $file");
        ensure(! isset($hashes[$hash]), "Duplicate portrait $file");
        $hashes[$hash] = true;
        ensure(($record['mime'] ?? null) === 'image/jpeg' && $reader->buffer($bytes) === 'image/jpeg', "Invalid MIME for $file");
        $photo = imagecreatefromstring($bytes);
        ensure($photo !== false, "Cannot decode $file");
        $side = imagesx($photo);
        ensure($side >= 400 && $side === imagesy($photo), "Invalid square crop for $file");
        ensure([$side, $side] === [$record['width'] ?? null, $record['height'] ?? null], "Invalid dimensions for $file");
        $values = preview($photo);
        ensure(max($values) - min($values) >= 60, "Flat image for $file");
        assertDistinct($previews, $values, $file);
        $previews[$file] = $values;
    }

    // An in-memory JPEG with different bytes must still be rejected as a copy.
    ob_start();
    imagejpeg($photo, null, 65);
    $copy = ob_get_clean();
    ensure(! isset($hashes[hash('sha256', $copy)]), 'Negative control needs distinct bytes');
    $sample = preview(imagecreatefromstring($copy));
    try {
        assertDistinct($previews, $sample, 'recompressed');
    } catch (UnexpectedValueException) {
        return;
    }

    throw new RuntimeException('Recompressed duplicate was accepted');
}

foreach (['manifest.json', 'README.md'] as $name) {
    $path = __DIR__.'/'.$name;
    ensure(is_file($path) && ! is_link($path) && filesize($path) > 0, "Missing or invalid $name");
}
checkPortraits(json_decode(file_get_contents(__DIR__.'/manifest.json'), true, flags: JSON_THROW_ON_ERROR));
echo "Portraits verified\n";
