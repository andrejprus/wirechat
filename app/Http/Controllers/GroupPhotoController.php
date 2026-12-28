<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\MessageSignatures;

/**
 * Serves a group photo when wirechat.storage.protect_group_photos is on. The
 * signed, expiring address is the permission: pages give it only to those they
 * show the group to, who need not be members (invite page, join window).
 */
class GroupPhotoController extends AttachmentController
{
    public function photo(Request $request, string $attachment): Response
    {
        abort_unless($request->hasValidRelativeSignature(), 403);

        $file = Wirechat::attachmentModelClass()::query()->find($attachment);

        // Never a message file, whose readers are checked one by one.
        abort_unless($file !== null && $file->attachable_type === Wirechat::groupModel()->getMorphClass()
            && app(MessageSignatures::class)->fileIntact($file), 404);

        $path = (string) $file->file_path;
        abort_unless(Storage::disk($this->storageDisk($path))->exists($path), 404);

        return $this->serve($path, (string) $file->mime_type, $this->downloadName($file));
    }
}
