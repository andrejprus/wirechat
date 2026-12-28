<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Http\Requests\ShowAttachmentRequest;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithAttachmentDownloads;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\MessageSignatures;
use Wirechat\Wirechat\Support\Thumbnails;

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
        abort_unless(app(MessageSignatures::class)->fileIntact($file), 404);

        $disk = Storage::disk($this->storageDisk((string) $file->file_path));
        abort_unless($disk->exists($file->file_path), 404);

        return $this->serve((string) $file->file_path, (string) $file->mime_type, $this->downloadName($file));
    }

    /** A file of a chat with a PIN must not stay readable in the browser's cache once it closes. */
    private function cacheControl(): string
    {
        $user = auth()->user();
        $file = request()->route('attachment');

        if ($user === null || ! is_numeric($file) || app(ChatLocks::class)->lockedConversations($user) === []) {
            return 'private, max-age=300';
        }

        $attachment = Wirechat::attachmentModelClass()::query()->find($file);
        $conversation = $attachment === null ? null : $this->resolveAttachmentConversation($attachment);

        return app(ChatLocks::class)->has($conversation?->getKey(), $user) ? 'no-store, private' : 'private, max-age=300';
    }

    /**
     * A new address for a link that expired on a page left open, for those who
     * may still have the file.
     */
    public function link(ShowAttachmentRequest $request): JsonResponse
    {
        $file = $request->attachment();
        $this->authorizeAttachmentDownload($file);
        abort_unless(app(MessageSignatures::class)->fileIntact($file), 404);

        $size = $request->query('size');
        $thumbnail = is_string($size) && isset(Thumbnails::SIZES[$size]) ? $file->thumbnailUrl($size, Wirechat::currentPanel()) : null;

        return response()->json(['url' => $thumbnail ?? $file->url])->header('Cache-Control', 'no-store, private');
    }

    protected function serve(string $filePath, string $mime, string $name): Response
    {
        $disk = Storage::disk($this->storageDisk($filePath));

        // Only types a browser cannot run as a page are shown in place.
        $inline = $mime === 'application/pdf'
            || (Str::startsWith($mime, ['image/', 'video/', 'audio/']) && ! str_contains($mime, 'svg'));
        $disposition = $inline ? 'inline' : 'attachment';
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => $this->cacheControl()];

        // The type that decided the disposition is the one the browser gets. A guess from
        // the content could differ, and calls an audio-only WebM or MP4 (a voice message) a video.
        $headers['Content-Type'] = $mime !== '' ? $mime : 'application/octet-stream';

        $path = $disk->path($filePath);

        // A local file supports range requests, which video players need.
        if (is_file($path)) {
            $response = response()->file($path, $headers);
            $response->setContentDisposition($disposition, $name, str_replace(['%', '/', '\\'], '_', Str::ascii($name)));
            $response->setPrivate();
            $response->headers->set('Cache-Control', $headers['Cache-Control']);

            return $response;
        }

        return $disk->response($filePath, $name, $headers, $disposition);
    }
}
