<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/**
 * $media and $files hold uploads, and a browser can set them to anything. A trait
 * hook, so a subclass with updatingMedia() and the like of its own keeps the check.
 */
trait ChecksUploadProperties
{
    public function updatingChecksUploadProperties(string $property, mixed $value): void
    {
        abort_if(($property === 'media' || $property === 'files') && ! is_array($value), 422);
    }
}
