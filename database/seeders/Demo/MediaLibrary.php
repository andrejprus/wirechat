<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Services\Account\ProfilePhoto;
use finfo;
use GdImage;
use Wirechat\Wirechat\Facades\Wirechat;

/** Only verified local assets are used. A licensed directory can replace either collection. */
final class MediaLibrary
{
    private array $index = [];

    public int $generatedArt = 0;

    public function __construct(private readonly Dataset $spec) {}

    /** Prepare a numbered, approved collection in place. Never replace a manifest or change a source photo. */
    public function preparePortraits(string $source, string $permission, bool $dry): int
    {
        $folder = $this->spec->directory.'/Portraits';
        $manifest = $folder.'/manifest.json';
        Dataset::ensure($this->spec->directory !== null && realpath($folder) === $folder && is_dir($folder)
            && ! file_exists($manifest) && ! is_link($manifest), 'Use a local Portraits/ without an existing manifest.json.');
        foreach ([$source, $permission] as $entry) {
            Dataset::ensure(filled($entry) && mb_check_encoding($entry, 'UTF-8') && ! preg_match('/[\x00-\x1f]/', $entry),
                'Declare both --source and --permission for the approved adult portraits.');
        }
        $records = [];
        for ($i = 1; $i <= $this->spec->users; $i++) {
            $file = sprintf('%03d.jpg', $i);
            $path = $folder.'/'.$file;
            Dataset::ensure(realpath($path) === $path && is_file($path) && is_readable($path), "Missing local portrait {$file}.");
            $size = @getimagesize($path);
            Dataset::ensure($size && $size[2] === IMAGETYPE_JPEG, "Invalid JPEG {$file}.");
            $records[$file] = [
                'source' => trim($source), 'permission' => trim($permission), 'sha256' => hash_file('sha256', $path),
                'mime' => 'image/jpeg', 'width' => $size[0], 'height' => $size[1],
            ];
        }
        $count = count($this->inspect($records));
        if ($dry) {
            return $count;
        }
        $json = json_encode($records, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        $stream = @fopen($manifest, 'xb');
        Dataset::ensure((bool) $stream, 'The portrait manifest already exists or could not be created.');
        $ok = false;
        try {
            $ok = chmod($manifest, 0600) && fwrite($stream, $json) === strlen($json) && fflush($stream);
        } finally {
            fclose($stream);
            if (! $ok) {
                unlink($manifest);
            }
        }
        Dataset::ensure($ok, 'Unable to save the complete portrait manifest.');

        return $count;
    }

    public function inspect(?array $prepared = null): array
    {
        if (! $this->spec->media) {
            return [];
        }

        Dataset::ensure(ProfilePhoto::supported() && function_exists('exif_read_data'), 'Install PHP GD (JPEG) and EXIF, or select --without-media.');
        $panel = Wirechat::getPanel('chats');
        Dataset::ensure($panel->hasMediaAttachments() && $panel->hasFileAttachments()
            && ! array_diff(['jpg', 'mp4'], $panel->getMediaMimes())
            && ! array_diff(['pdf', 'txt'], $panel->getFileMimes()), 'The test panel must allow JPEG, MP4, PDF and TXT attachments.');
        Dataset::ensure(config('filesystems.disks.'.Wirechat::storage()->disk().'.driver') === 'local'
            && config('filesystems.disks.local.driver') === 'local', 'The demo requires local storage disks.');

        Handouts::check();
        $this->index = [];
        $this->generatedArt = 0;
        $directory = $this->spec->directory;
        Dataset::ensure($directory === null || is_dir($directory.'/Scenes') || is_dir($directory.'/Portraits'),
            'Expected Portraits/ or Scenes/ inside the selected media directory.');
        $hashes = $portraits = [];
        $collections = $this->spec->usesBundledScenes() ? ['Portraits', 'Scenes', 'Albums'] : ['Portraits', 'Scenes'];
        foreach ($collections as $type) {
            $custom = $type !== 'Albums' && $directory && is_dir($directory.'/'.$type);
            $root = ($custom ? $directory : __DIR__).'/'.$type;
            $manifest = $root.'/manifest.json';
            if ($type === 'Portraits' && $prepared !== null) {
                $records = $prepared;
            } else {
                Dataset::ensure(is_file($manifest) && ! is_link($manifest), "Missing {$type}/manifest.json.");
                $records = json_decode(file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR);
            }
            $names = [];
            if ($type === 'Portraits') {
                for ($i = 1; $i <= $this->spec->users; $i++) {
                    $name = sprintf('%03d.jpg', $i);
                    if ($i > 100 && ! isset($records[$name])) {
                        $this->generatedArt++;
                    } else {
                        $names[] = $name;
                    }
                }
            } else {
                $files = $type === 'Albums'
                    ? array_map(fn ($n) => $n.'.jpg', range(1, 9))
                    : ['cover.jpg', 'motion.mp4', ...array_map(fn ($n) => $n.'.jpg', range(1, 8))];
                for ($topic = 1; $topic <= 10; $topic++) {
                    foreach ($files as $file) {
                        $names[] = $topic.'/'.$file;
                    }
                }
                if ($type === 'Albums') {
                    array_push($names, ...Marketplace::photos());
                }
            }

            $reader = new finfo(FILEINFO_MIME_TYPE);
            foreach ($names as $file) {
                $id = $type.'/'.$file;
                $meta = $records[$file] ?? [];
                $path = $root.'/'.$file;
                Dataset::ensure(is_file($path) && ! is_link($path) && realpath($path) === $path
                    && is_readable($path) && filled($meta['source'] ?? null) && filled($meta['permission'] ?? null),
                    "Missing local source or permission for {$id}.");
                $hash = hash_file('sha256', $path);
                Dataset::ensure(($meta['sha256'] ?? null) === $hash && ! isset($hashes[$hash]), "Changed or duplicate media source {$id}.");
                $hashes[$hash] = true;
                $video = str_ends_with($file, '.mp4');
                $mime = $video ? 'video/mp4' : 'image/jpeg';
                Dataset::ensure(($meta['mime'] ?? null) === $mime && $reader->file($path) === $mime
                    && filesize($path) <= $panel->getMediaMaxUploadSize() * 1024, "Invalid MIME or size for {$id}.");
                if (! $video) {
                    $size = getimagesize($path);
                    Dataset::ensure($size && [$size[0], $size[1]] === [$meta['width'] ?? null, $meta['height'] ?? null]
                        && $size[0] * $size[1] <= 16000000 && min($size[0], $size[1]) >= 160, "Incorrect dimensions at {$id}.");
                    $image = @imagecreatefromjpeg($path);
                    Dataset::ensure($image !== false, "Cannot decode {$id}.");
                    if ($type === 'Portraits') {
                        $portraits[$id] = self::checkCrop($id, $image, $portraits);
                    }
                    unset($image);
                } else {
                    $videoBytes = file_get_contents($path);
                    Dataset::ensure(($meta['width'] ?? 0) > 0 && ($meta['height'] ?? 0) > 0
                        && str_contains($videoBytes, 'moov') && str_contains($videoBytes, 'mdat'), "Missing video metadata in {$id}.");
                    unset($videoBytes);
                }

                $this->index[$id] = ['id' => $id, 'path' => $path, 'bytes' => filesize($path),
                    'status' => 'verified', 'sha256' => $hash, 'source' => $meta['source'],
                    'permission' => $meta['permission'], 'mime' => $mime, 'width' => $meta['width'], 'height' => $meta['height']];
            }
        }

        if ($panel->hasVoiceMessages() && ($this->spec->locales['en'] ?? 0) > 0) {
            $notes = json_decode(file_get_contents(__DIR__.'/Recordings/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
            foreach (['offline.mp3', 'query.mp3'] as $name) {
                $id = 'Recordings/'.$name;
                $path = __DIR__.'/'.$id;
                $note = $notes[$name] ?? [];
                Dataset::ensure(is_file($path) && realpath($path) === $path && filled($note['permission'] ?? null)
                    && filled($note['source'] ?? null) && filled($note['transcript'] ?? null)
                    && ($note['mime'] ?? null) === 'audio/mpeg' && $reader->file($path) === 'audio/mpeg'
                    && ($note['sha256'] ?? null) === hash_file('sha256', $path) && ! isset($hashes[$note['sha256']])
                    && ($note['seconds'] ?? 0) > 0 && $note['seconds'] <= $panel->getVoiceMessageMaxDuration()
                    && filesize($path) <= $panel->getVoiceMessageMaxUploadSize() * 1024, "Invalid or unsupported voice note {$id}.");
                $hashes[$note['sha256']] = true;
                $this->index[$id] = ['id' => $id, 'path' => $path, 'bytes' => filesize($path), 'status' => 'verified'] + $note;
            }
        }

        return $this->index;
    }

    /** Catch the same center crop re-encoded with another quality or resolution. */
    private static function checkCrop(string $id, GdImage $photo, array $seen): array
    {
        $grid = imagecreatetruecolor(8, 8);
        $side = min(imagesx($photo), imagesy($photo));
        imagecopyresampled($grid, $photo, 0, 0, intdiv(imagesx($photo) - $side, 2), intdiv(imagesy($photo) - $side, 2),
            8, 8, $side, $side);
        $values = [];
        for ($k = 0; $k < 64; $k++) {
            $rgb = imagecolorat($grid, $k % 8, intdiv($k, 8));
            $values[] = (3 * ($rgb >> 16) + 6 * (($rgb >> 8) & 255) + ($rgb & 255)) / 10;
        }
        foreach ($seen as $other => $previous) {
            $delta = 0;
            foreach ($values as $k => $value) {
                $delta += abs($value - $previous[$k]);
                if ($delta > 64 * 8) {
                    continue 2;
                }
            }
            Dataset::ensure(false, "Very similar portrait crops at {$other} and {$id}.");
        }

        return $values;
    }

    public function source(string $id): array
    {
        Dataset::ensure(isset($this->index[$id]), "Unknown media source {$id}.");

        return $this->index[$id];
    }

    public function portraitId(int $person): string
    {
        $id = sprintf('Portraits/%03d.jpg', $person);

        return $person > 100 && ! isset($this->index[$id]) ? 'generated/art/'.$person : $id;
    }

    /** The account editor accepts a square 512px JPEG and re-encodes it on storage. */
    public function portrait(int $person): string
    {
        $id = $this->portraitId($person);
        $size = ProfilePhoto::SIZE;
        $square = imagecreatetruecolor($size, $size);
        if (str_starts_with($id, 'generated/')) {
            $this->abstractArtwork($square, $person);
        } else {
            $path = $this->source($id)['path'];
            $image = imagecreatefromjpeg($path);
            $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($image, IMG_FLIP_HORIZONTAL);
            }
            $degrees = match ($orientation) {
                3, 4 => 180,
                5, 8 => 90,
                6, 7 => -90,
                default => 0,
            };
            if ($degrees !== 0) {
                $image = imagerotate($image, $degrees, 0);
            }
            $side = min(imagesx($image), imagesy($image));
            imagecopyresampled($square, $image, 0, 0, intdiv(imagesx($image) - $side, 2),
                intdiv(imagesy($image) - $side, 2), $size, $size, $side, $side);
        }

        ob_start();
        try {
            imagejpeg($square, null, 92);

            return 'data:image/jpeg;base64,'.base64_encode(ob_get_contents());
        } finally {
            ob_end_clean();
        }
    }

    /** Extra load-test users only. These are always reported separately from portraits. */
    private function abstractArtwork(GdImage $canvas, int $id): void
    {
        imagefill($canvas, 0, 0, $this->spec->number("sky:{$id}", 0x777777) | 0x808080);
        imagefilledellipse($canvas, 150 + $this->spec->number("sun:{$id}", 200), 168, 154, 154, 0xFFE6AA);
        for ($i = 0; $i < 5; $i++) {
            $points = [0, 512];
            for ($x = 0; $x <= 512; $x += 64) {
                array_push($points, $x, 165 + $i * 50 + $this->spec->number("ridge:{$id}:{$x}:{$i}", 100));
            }
            array_push($points, 512, 512);
            imagefilledpolygon($canvas, $points, $this->spec->number("mountain:{$id}:{$i}", 0x606060) | 0x122840);
        }
    }
}
