<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

/**
 * Small WebP copies of attached images and group photos, made on first request.
 * Off by default; needs intervention/image and GD or Imagick with WebP.
 */
trait HasImageThumbnails
{
    protected bool|Closure $imageThumbnails = false;

    public function imageThumbnails(bool|Closure $condition = true): static
    {
        $this->imageThumbnails = $condition;

        return $this;
    }

    public function hasImageThumbnails(): bool
    {
        return (bool) $this->evaluate($this->imageThumbnails);
    }
}
