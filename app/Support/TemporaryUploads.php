<?php

namespace Wirechat\Wirechat\Support;

use League\Flysystem\FilesystemException;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Features\SupportFileUploads\WithFileUploads;

/**
 * Files that are uploaded and not sent yet. The composer of both screens keeps
 * them where Livewire keeps its temporary uploads.
 */
final class TemporaryUploads
{
    /**
     * Those of the uploads whose files are still there, under their keys.
     *
     * @param  array<array-key, mixed>  $uploads
     * @return array<array-key, TemporaryUploadedFile>
     */
    public static function available(array $uploads): array
    {
        return array_filter($uploads, static function ($file): bool {
            try {
                return $file instanceof TemporaryUploadedFile && $file->exists();
            } catch (FilesystemException $e) {
                report($e);

                return false;
            }
        });
    }

    /** Removes what was left for a day. Livewire does this as one of its own uploads ends. */
    public static function clean(): void
    {
        if (! FileUploadConfiguration::shouldCleanupOldUploads()) {
            return;
        }

        (new class
        {
            use WithFileUploads;

            public function clean(): void
            {
                $this->cleanupOldUploads();
            }
        })->clean();
    }
}
