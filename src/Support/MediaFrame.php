<?php

namespace Wirechat\Wirechat\Support;

use Wirechat\Wirechat\Models\Attachment;

/**
 * The shape of an image or video frame, so that its space is reserved before the file has loaded.
 */
class MediaFrame
{
    /**
     * @return array{imageWidth: int, imageHeight: int, imageOrientation: string, imageFrame: string|null}
     */
    public static function image(?Attachment $attachment): array
    {
        $width = (int) data_get($attachment?->meta, 'image.width', 0);
        $height = (int) data_get($attachment?->meta, 'image.height', 0);
        $orientation = data_get($attachment?->meta, 'image.orientation');

        if (! self::isOrientation($orientation)) {
            $orientation = $height > $width ? 'portrait' : 'landscape';
        }

        // With known dimensions the frame takes the shape of the image, so there are no
        // bars around it, and its space is still reserved before the image has loaded.
        $frame = null;

        if ($width > 0 && $height > 0) {
            $ratio = $width / $height;
            $frameWidth = $orientation === 'portrait' ? 24 * $ratio : min(14.625 * $ratio, 26);
            // Set on the image, not the frame: a replaced element with max-width may shrink
            // below this width inside the message bubble.
            $frame = sprintf('width: %.3Frem; height: auto; aspect-ratio: %d / %d', $frameWidth, $width, $height);
        }

        return ['imageWidth' => $width, 'imageHeight' => $height, 'imageOrientation' => $orientation, 'imageFrame' => $frame];
    }

    /**
     * @return array{videoWidth: int, videoHeight: int, videoFrameOrientation: string|null}
     */
    public static function video(Attachment $attachment): array
    {
        $width = (int) data_get($attachment->meta, 'video.width', 0);
        $height = (int) data_get($attachment->meta, 'video.height', 0);
        $orientation = data_get($attachment->meta, 'video.orientation');

        if (! self::isOrientation($orientation)) {
            $orientation = $height > $width ? 'portrait' : null;
        }

        return ['videoWidth' => $width, 'videoHeight' => $height, 'videoFrameOrientation' => $orientation];
    }

    /**
     * A stated orientation wins over the dimensions; without either the video is landscape.
     */
    public static function isPortraitVideo(mixed $orientation, mixed $width, mixed $height): bool
    {
        if (self::isOrientation($orientation)) {
            return $orientation === 'portrait';
        }

        $width = is_numeric($width) ? (int) $width : 0;
        $height = is_numeric($height) ? (int) $height : 0;

        return $width > 0 && $height > $width;
    }

    private static function isOrientation(mixed $orientation): bool
    {
        return in_array($orientation, ['portrait', 'landscape'], true);
    }
}
