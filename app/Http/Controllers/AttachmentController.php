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

        return $this->serve((string) $file->file_path, (string) $file->mime_type);
    }

    protected function serve(string $filePath, string $mime): Response
    {
        $disk = Storage::disk($this->storageDisk());

        // Only types a browser cannot run as a page are shown in place.
        $inline = $mime === 'application/pdf'
            || (Str::startsWith($mime, ['image/', 'video/', 'audio/']) && ! str_contains($mime, 'svg'));
        $disposition = $inline ? 'inline' : 'attachment';
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300'];

        // Guessing from the content calls an audio-only WebM or MP4 (a voice message) a video.
        if (Str::startsWith($mime, 'audio/')) {
            $headers['Content-Type'] = $mime;
        }

        $path = $disk->path($filePath);

        // A local file supports range requests, which video players need.
        if (is_file($path)) {
            $response = response()->file($path, $headers);
            $response->setContentDisposition($disposition, basename($filePath));
            $response->setPrivate();

            return $response;
        }

        return $disk->response($filePath, basename($filePath), $headers, $disposition);
    }
}
