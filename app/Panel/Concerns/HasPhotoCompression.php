<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use Wirechat\Wirechat\Support\MediaOptimizer;

/**
 * Photos and videos sent as media are kept small, with no choice for the sender:
 * the browser scales photos before the upload, the server does so again for what
 * arrives large and transcodes videos. Files sent as files are never changed,
 * unless photoMetadataStripping() is on: then every picture, however it is sent,
 * is kept only as WebP without any metadata.
 */
trait HasPhotoCompression
{
    protected bool|Closure $photoCompression = true;

    protected int $photoMaxSide = MediaOptimizer::PHOTO_SIDE;

    protected int $photoQuality = MediaOptimizer::PHOTO_QUALITY;

    protected bool|Closure $photoMetadataStripping = false;

    protected int $cleanPhotoQuality = MediaOptimizer::CLEAN_QUALITY;

    /**
     * Every picture that comes in (chat, as media or file, forwards, group photos,
     * moderation files) is drawn anew as WebP with no EXIF, GPS, XMP, IPTC, colour
     * profile or comments; one that cannot be is refused. Videos are not covered.
     *
     * @param  int  $quality  of the WebP, 1 to 100
     */
    public function photoMetadataStripping(bool|Closure $condition = true, int $quality = MediaOptimizer::CLEAN_QUALITY): static
    {
        $this->photoMetadataStripping = $condition;
        $this->cleanPhotoQuality = min(100, max(1, $quality));

        return $this;
    }

    public function hasPhotoMetadataStripping(): bool
    {
        return (bool) $this->evaluate($this->photoMetadataStripping);
    }

    public function getCleanPhotoQuality(): int
    {
        return $this->cleanPhotoQuality;
    }

    /**
     * @param  int  $maxSide  the longest side of a photo in pixels
     * @param  int  $quality  of the JPEG, 1 to 100
     */
    public function photoCompression(bool|Closure $condition = true, int $maxSide = MediaOptimizer::PHOTO_SIDE, int $quality = MediaOptimizer::PHOTO_QUALITY): static
    {
        $this->photoCompression = $condition;
        $this->photoMaxSide = max(1, $maxSide);
        $this->photoQuality = min(100, max(1, $quality));

        return $this;
    }

    public function hasPhotoCompression(): bool
    {
        return (bool) $this->evaluate($this->photoCompression);
    }

    public function getPhotoMaxSide(): int
    {
        return $this->photoMaxSide;
    }

    public function getPhotoQuality(): int
    {
        return $this->photoQuality;
    }
}
