<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use Wirechat\Wirechat\Support\MediaOptimizer;

/**
 * Photos and videos sent as media are kept small, with no choice for the sender:
 * the browser scales photos before the upload, the server does so again for what
 * arrives large and transcodes videos. Files sent as files keep their size.
 * Metadata is removed from every picture and video whatever is set here.
 */
trait HasPhotoCompression
{
    protected bool|Closure $photoCompression = true;

    protected int $photoMaxSide = MediaOptimizer::PHOTO_SIDE;

    protected int $photoQuality = MediaOptimizer::PHOTO_QUALITY;

    /**
     * @param  int  $maxSide  the longest side of a photo in pixels
     * @param  int  $quality  of the JPEG the browser uploads, 1 to 100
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
