<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithAttachmentDownloads;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\Access;

/**
 * Serves message attachments when wirechat.storage.protect_attachments is on.
 */
class AttachmentController extends Controller
{
    use InteractsWithAttachmentDownloads;

    public function show(Request $request, string $attachment): Response
    {
        $registry = app(PanelRegistry::class);
        $panel = $registry->get((string) $request->query('panel'));
        abort_if($panel === null, 404);
        $registry->setCurrent($panel->getId());

        $guard = array_find($panel->getGuards(), fn (string $guard): bool => Auth::guard($guard)->check());

        if ($guard !== null) {
            Auth::shouldUse($guard);
        }

        $user = Auth::user();
        abort_unless($user !== null, 401);
        abort_unless(Access::panel($user, $panel), 403);

        $file = Wirechat::attachmentModelClass()::query()->findOrFail($attachment);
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
