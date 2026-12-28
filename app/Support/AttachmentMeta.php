<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;
use Wirechat\Wirechat\Contracts\TypedColumn;

/**
 * The `meta` column of an attachment: measured from a file, or read back from the
 * column. Keys it does not know are kept.
 */
final readonly class AttachmentMeta implements TypedColumn
{
    /**
     * @param  array<array-key, mixed>  $data
     */
    private function __construct(private array $data) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data = []): self
    {
        return new self($data);
    }

    public static function fromUploadedFile(UploadedFile $file, string $mimeType): self
    {
        $path = $file->getRealPath();

        return self::measured(
            $file->getSize(),
            Str::startsWith($mimeType, 'image/') ? self::measureImage($path) : null,
            Str::startsWith($mimeType, 'video/') ? self::measureVideo($path) : null,
            self::hasLength($mimeType) ? MediaDuration::probe($path) : null,
        );
    }

    /** Measured from bytes that are about to be, or have just been, stored. */
    public static function fromBytes(string $bytes, string $mimeType): self
    {
        $file = tmpfile();

        if ($file === false) {
            return self::fromArray(['size' => strlen($bytes)]);
        }

        try {
            fwrite($file, $bytes);

            return self::fromLocalPath(stream_get_meta_data($file)['uri'], $mimeType, strlen($bytes));
        } finally {
            fclose($file);
        }
    }

    public static function fromLocalPath(string $path, string $mimeType, ?int $size = null, bool $isImage = false, bool $isVideo = false): self
    {
        return self::measured(
            $size,
            ($isImage || Str::startsWith($mimeType, 'image/')) ? self::measureImage($path) : null,
            ($isVideo || Str::startsWith($mimeType, 'video/')) ? self::measureVideo($path) : null,
            ($isVideo || self::hasLength($mimeType)) ? MediaDuration::probe($path) : null,
        );
    }

    /**
     * The same meta for a file recorded in the chat. Only the server writes these keys.
     */
    public function withRecording(string $kind, ?int $duration): self
    {
        $data = ['recording' => $kind] + $this->data;

        // What the recorder reports, already clamped; without it the length is
        // measured when it is first shown.
        unset($data['duration']);

        if ($duration !== null) {
            $data['duration'] = $duration;
        }

        return new self($data);
    }

    /** 'voice', 'video_message' or null for an ordinary attachment. */
    public function recording(): ?string
    {
        $kind = $this->data['recording'] ?? null;

        return in_array($kind, ['voice', 'video_message'], true) ? $kind : null;
    }

    private static function hasLength(string $mimeType): bool
    {
        return Str::startsWith($mimeType, ['audio/', 'video/']);
    }

    /** Seconds: measured from the file, or reported by the recording browser and clamped by the server. */
    public function duration(): ?int
    {
        $duration = $this->data['duration'] ?? null;

        return is_numeric($duration) && $duration > 0 ? (int) $duration : null;
    }

    /**
     * The stored file size in bytes, or null when it is missing or not a number.
     */
    public function size(): ?int
    {
        $size = $this->data['size'] ?? null;

        return is_numeric($size) ? (int) $size : null;
    }

    /**
     * @return array<array-key, mixed> width, height, orientation and aspect_ratio; empty when unknown
     */
    public function image(): array
    {
        return is_array($this->data['image'] ?? null) ? $this->data['image'] : [];
    }

    /**
     * @return array<array-key, mixed> as image(), plus rotation
     */
    public function video(): array
    {
        return is_array($this->data['video'] ?? null) ? $this->data['video'] : [];
    }

    /**
     * @return array<array-key, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function toColumn(array $current): array
    {
        return $this->data;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->data;
    }

    /**
     * @param  array<string, mixed>|null  $image
     * @param  array<string, mixed>|null  $video
     */
    private static function measured(?int $size, ?array $image, ?array $video, ?int $duration = null): self
    {
        $data = ['size' => $size];

        if ($image !== null) {
            $data['image'] = $image;
        }

        if ($video !== null) {
            $data['video'] = $video;
        }

        if ($duration !== null) {
            $data['duration'] = $duration;
        }

        return new self($data);
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function measureImage(string|false|null $path): ?array
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        try {
            $size = getimagesize($path);

            if (! is_array($size)) {
                return null;
            }

            $width = (int) $size[0];
            $height = (int) $size[1];

            // Shown turned by a quarter.
            return ImageMetadata::orientation((string) file_get_contents($path, length: 262144)) >= 5
                ? self::dimensions($height, $width)
                : self::dimensions($width, $height);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function measureVideo(string|false|null $path): ?array
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        $ffprobe = MediaOptimizer::binary('ffprobe');

        if (! is_string($ffprobe) || $ffprobe === '') {
            return null;
        }

        try {
            $process = new Process([
                $ffprobe,
                '-v',
                'error',
                '-protocol_whitelist',
                'file',
                '-format_whitelist',
                MediaDuration::PROBED,
                '-select_streams',
                'v:0',
                '-show_entries',
                'stream=width,height:stream_tags=rotate:stream_side_data=rotation',
                '-of',
                'json',
                $path,
            ]);

            $process->setTimeout(5);
            $process->run();

            if (! $process->isSuccessful()) {
                return null;
            }

            $payload = json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
            $stream = $payload['streams'][0] ?? null;

            if (! is_array($stream)) {
                return null;
            }

            $width = (int) ($stream['width'] ?? 0);
            $height = (int) ($stream['height'] ?? 0);

            if ($width <= 0 || $height <= 0) {
                return null;
            }

            $rotation = self::rotation($stream);
            [$displayWidth, $displayHeight] = self::displayDimensions($width, $height, $rotation);

            $video = self::dimensions($displayWidth, $displayHeight);

            if ($video === null) {
                return null;
            }

            if ($rotation !== null) {
                $video['rotation'] = $rotation;
            }

            return $video;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function dimensions(int $width, int $height): ?array
    {
        if ($width <= 0 || $height <= 0) {
            return null;
        }

        return [
            'width' => $width,
            'height' => $height,
            'orientation' => $height > $width ? 'portrait' : ($width > $height ? 'landscape' : 'square'),
            'aspect_ratio' => round($width / $height, 4),
        ];
    }

    /**
     * @param  array<string, mixed>  $stream
     */
    private static function rotation(array $stream): ?int
    {
        $candidates = [
            $stream['tags']['rotate'] ?? null,
        ];

        foreach (($stream['side_data_list'] ?? []) as $sideData) {
            if (is_array($sideData) && array_key_exists('rotation', $sideData)) {
                $candidates[] = $sideData['rotation'];
            }
        }

        foreach ($candidates as $candidate) {
            if (is_numeric($candidate)) {
                return (int) round((float) $candidate);
            }
        }

        return null;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private static function displayDimensions(int $width, int $height, ?int $rotation): array
    {
        $normalizedRotation = $rotation === null
            ? 0
            : (($rotation % 360) + 360) % 360;

        if (in_array($normalizedRotation, [90, 270], true)) {
            return [$height, $width];
        }

        return [$width, $height];
    }
}
