<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Http\Requests\ShowAttachmentRequest;
use Wirechat\Wirechat\Support\MessageSignatures;
use Wirechat\Wirechat\Support\Thumbnails;

/**
 * Serves a resized copy of an image attachment or group photo, to those who may
 * download the file itself. The file itself is served when it cannot be resized.
 */
class AttachmentImageController extends AttachmentController
{
    public function image(ShowAttachmentRequest $request, #[RouteParameter] string $size): Response
    {
        $file = $request->attachment();
        $this->authorizeAttachmentDownload($file);
        abort_unless(app(MessageSignatures::class)->fileIntact($file), 404);

        abort_unless((bool) Wirechat::currentPanel()?->hasImageThumbnails() && Thumbnails::supports($file), 404);

        $disk = Storage::disk($this->storageDisk((string) $file->file_path));
        abort_unless($disk->exists($file->file_path), 404);

        $copy = Thumbnails::make($file, $size);

        $name = $this->downloadName($file);

        return $copy === null
            ? $this->serve((string) $file->file_path, (string) $file->mime_type, $name)
            : $this->serve($copy, 'image/webp', pathinfo($name, PATHINFO_FILENAME).'.webp');
    }
}
