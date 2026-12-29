<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\FilesystemException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * The public disk by its address, for a web folder that has no link to it: the
 * hosting lets PHP make none. Where public/storage exists, the web server
 * answers these addresses itself. Nothing outside that disk is reached.
 */
final class PublicFileController
{
    /** Names of folders and a file, none hidden: no "..", and no backslash, which the disk reads as "/". */
    private const string PATH = '~\A[^./\\\\][^/\\\\]*(?:/[^./\\\\][^/\\\\]*)*\z~';

    public function __invoke(Request $request, string $path): BinaryFileResponse
    {
        abort_unless(preg_match(self::PATH, $path) === 1 && ! $this->keptPrivate($path), 404);

        $disk = Storage::disk('public');

        try {
            abort_unless($disk->fileExists($path), 404);
            $mime = (string) ($disk->mimeType($path) ?: 'application/octet-stream');
        } catch (FilesystemException) {
            abort(404);
        }

        // As for attachments: only types a browser cannot run as a page are shown in place.
        $inline = $mime === 'application/pdf'
            || (Str::startsWith($mime, ['image/', 'video/', 'audio/']) && ! str_contains($mime, 'svg'));
        $name = basename($path);

        $response = response()->file($disk->path($path), ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff']);
        $response->setContentDisposition($inline ? 'inline' : 'attachment', $name, str_replace(['%', '\\'], '_', Str::ascii($name)) ?: 'file');
        $response->setMaxAge(86400);
        $response->isNotModified($request);

        return $response;
    }

    /** Where message files and group photos are kept private, their folder hands out nothing here either. */
    private function keptPrivate(string $path): bool
    {
        $storage = Wirechat::storage();

        return $storage->messageDisk() !== 'public' && $storage->groupPhotoDisk() !== 'public'
            && Str::startsWith(Str::lower($path), Str::lower($storage->attachmentsDirectory()).'/');
    }
}
