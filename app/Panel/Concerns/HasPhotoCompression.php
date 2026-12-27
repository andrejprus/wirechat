<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

/**
 * Photos sent as media are made smaller in the browser before the upload, unless
 * the sender unticks it, and the server removes what is left of their metadata,
 * such as where they were taken. Files sent as files are never changed.
 */
trait HasPhotoCompression
{
    protected bool|Closure $photoCompression = false;

    protected int $photoMaxSide = 1280;

    protected int $photoHdMaxSide = 2560;

    protected int $photoQuality = 87;

    /**
     * @param  int  $maxSide  the longest side in pixels
     * @param  int  $hdMaxSide  the longest side of a photo sent in HD
     * @param  int  $quality  of the JPEG, 1 to 100
     */
    public function photoCompression(bool|Closure $condition = true, int $maxSide = 1280, int $hdMaxSide = 2560, int $quality = 87): static
    {
        $this->photoCompression = $condition;
        $this->photoMaxSide = max(1, $maxSide);
        $this->photoHdMaxSide = max($this->photoMaxSide, $hdMaxSide);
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

    public function getPhotoHdMaxSide(): int
    {
        return $this->photoHdMaxSide;
    }

    public function getPhotoQuality(): int
    {
        return $this->photoQuality;
    }
}
