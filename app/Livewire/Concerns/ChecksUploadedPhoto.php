<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/**
 * $photo holds one upload, and the component validates its value. A trait hook,
 * so that a subclass with updatingPhoto() of its own keeps the check.
 */
trait ChecksUploadedPhoto
{
    /** A key inside one upload ends in a server error. */
    public function updatingChecksUploadedPhoto(string $property): void
    {
        abort_if(str_starts_with($property, 'photo.'), 422);
    }
}
