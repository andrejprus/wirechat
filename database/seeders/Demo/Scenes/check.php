<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Scenes;

use finfo;
use RuntimeException;
use UnexpectedValueException;

function ensure(bool $condition, string $reason): void
{
    if (! $condition) {
        throw new UnexpectedValueException($reason);
    }
}

/**
 * Read the small, unfragmented MP4 format produced by render.mjs. These fixtures
 * have one track with a version-zero header and 32-bit box lengths.
 */
function boxes(string $data): array
{
    $result = [];
    for ($i = 0, $end = strlen($data); $i < $end; $i += $size) {
        ensure($end - $i >= 8, 'Truncated MP4 header');
        $size = unpack('N', $data, $i)[1];
        $name = substr($data, $i + 4, 4);
        ensure($size >= 8 && $size <= $end - $i, 'Invalid MP4 box length');
        ensure(! isset($result[$name]), 'Multiple tracks or duplicate MP4 boxes');
        $result[$name] = substr($data, $i + 8, $size - 8);
    }

    return $result;
}

function checkClip(string $bytes): array
{
    $file = boxes($bytes);
    ensure(isset($file['ftyp'], $file['moov'], $file['mdat']), 'Incomplete MP4');
    ensure(strpos($bytes, 'moov') < strpos($bytes, 'mdat'), 'Missing fast start');
    $movie = boxes($file['moov']);
    $track = boxes($movie['trak']);
    $media = boxes($track['mdia']);
    $samples = boxes(boxes($media['minf'])['stbl']);
    ensure(substr($media['hdlr'], 8, 4) === 'vide', 'Expected a single video track');
    ensure(substr($samples['stsd'], 12, 4) === 'avc1', 'Expected H.264');
    ensure(unpack('N', $samples['stsz'], 8)[1] === 120, 'Expected 120 frames');
    [$scale, $length] = array_values(unpack('N2', $media['mdhd'], 12));
    ensure($scale > 0 && $length === 5 * $scale, 'Expected five seconds');
    $dimensions = array_values(unpack('n2', $samples['stsd'], 40));
    ensure($dimensions === [640, 360], 'Invalid video dimensions');

    return $dimensions;
}

function checkLibrary(array $manifest): array
{
    $reader = new finfo(FILEINFO_MIME_TYPE);
    $seen = [];
    $shapes = ['portrait' => 0, 'landscape' => 0, 'square' => 0];
    foreach (range(1, 10) as $topic) {
        $names = ['cover.jpg', ...array_map(fn ($n) => "$n.jpg", range(1, 8)), 'motion.mp4'];
        $folder = __DIR__."/$topic";
        $files = array_diff(scandir($folder), ['.', '..']);
        ensure(! is_link($folder) && ! array_diff($files, $names), "Unexpected entry in $topic");
        foreach ($names as $name) {
            $key = "$topic/$name";
            $path = __DIR__."/$key";
            $meta = $manifest[$key] ?? null;
            ensure(is_array($meta) && is_file($path) && ! is_link($path), "Missing or linked entry $key");
            foreach (['source', 'permission'] as $field) {
                ensure(is_string($meta[$field] ?? null) && trim($meta[$field]) !== '', "Missing $field for $key");
            }

            $hash = $meta['sha256'] ?? null;
            ensure(is_string($hash), "Missing SHA-256 for $key");
            ensure(! isset($seen[$hash]), "Duplicate asset $key");
            $bytes = file_get_contents($path);
            ensure(hash('sha256', $bytes) === $hash, "Hash mismatch for $key");
            $seen[$hash] = $key;
            $mime = $name === 'motion.mp4' ? 'video/mp4' : 'image/jpeg';
            ensure(($meta['mime'] ?? null) === $mime && $reader->buffer($bytes) === $mime, "MIME mismatch for $key");
            if ($mime === 'image/jpeg') {
                $photo = imagecreatefromstring($bytes);
                ensure($photo !== false, "Cannot decode $key");
                [$width, $height] = [imagesx($photo), imagesy($photo)];
                ensure(min($width, $height) >= 216 && max($width, $height) >= 400, "Too small $key");
                if ($name === 'cover.jpg') {
                    ensure($width === $height, "Expected square cover $key");
                } else {
                    $shapes[match ($width <=> $height) {
                        -1 => 'portrait',
                        0 => 'square',
                        1 => 'landscape',
                    }]++;
                }
            } else {
                [$width, $height] = checkClip($bytes);
            }
            ensure([$width, $height] === [$meta['width'] ?? null, $meta['height'] ?? null], "Dimensions differ for $key");
        }
    }

    ensure(count($manifest) === count($seen), 'Unexpected manifest entries');
    ensure(min($shapes) > 0, 'Missing a photo shape');

    return $shapes;
}

$manifest = json_decode(file_get_contents(__DIR__.'/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
$shapes = checkLibrary($manifest);

// Exercise failures in memory without touching the shipped examples.
foreach ([
    'Hash mismatch' => static fn () => checkLibrary(array_replace($manifest, ['1/1.jpg' => $manifest['1/2.jpg']])),
    'Duplicate asset' => static fn () => checkLibrary(array_replace($manifest, ['1/2.jpg' => $manifest['1/1.jpg']])),
    'Missing or linked' => static fn () => checkLibrary(array_slice($manifest, 1, preserve_keys: true)),
    'Invalid MP4 box' => static fn () => checkClip(substr(file_get_contents(__DIR__.'/1/motion.mp4'), 0, -1)),
] as $expected => $control) {
    try {
        $control();
        throw new RuntimeException("Control failed to detect $expected");
    } catch (UnexpectedValueException $error) {
        ensure(str_starts_with($error->getMessage(), $expected), $error->getMessage());
    }
}

echo 'Scenes verified. '.count($manifest).' distinct assets. '.json_encode($shapes, JSON_THROW_ON_ERROR).PHP_EOL;
