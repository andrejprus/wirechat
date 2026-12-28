<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Support\FileName;

/** The file a person sent with an appeal. */
class AppealFileDownload
{
    public function __invoke(Request $request, int $appeal): StreamedResponse
    {
        abort_unless($request->user() instanceof User && $request->user()->canAdminister('appeals.handle'), 403);
        $record = Appeal::query()->findOrFail($appeal);
        abort_unless($record->file_path !== null && Storage::disk('local')->exists($record->file_path), 404);

        return Storage::disk('local')->download($record->file_path, FileName::safe((string) $record->file_name, null, $record->file_path));
    }
}
