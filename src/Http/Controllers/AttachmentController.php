<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Http\Requests\ShowAttachmentRequest;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithAttachmentDownloads;

/**
 * Serves message attachments when wirechat.storage.protect_attachments is on.
 */
class AttachmentController extends Controller
{
    use InteractsWithAttachmentDownloads;

    public function show(ShowAttachmentRequest $request): Response
    {
        $file = $request->attachment();
        $this->authorizeAttachmentDownload($file);

        $disk = Storage::disk($this->storageDisk());
        abort_unless($disk->exists($file->file_path), 404);

        // Only types a browser cannot run as a page are shown in place.
        $mime = (string) $file->mime_type;
        $inline = $mime === 'application/pdf'
            || (Str::startsWith($mime, ['image/', 'video/', 'audio/']) && ! str_contains($mime, 'svg'));
        $disposition = $inline ? 'inline' : 'attachment';
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300'];

        $path = $disk->path($file->file_path);

        // A local file supports range requests, which video players need.
        if (is_file($path)) {
            $response = response()->file($path, $headers);
            $response->setContentDisposition($disposition, basename($file->file_path));
            $response->setPrivate();

            return $response;
        }

        return $disk->response($file->file_path, basename($file->file_path), $headers, $disposition);
    }
}
