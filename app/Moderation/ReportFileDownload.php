<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The screenshot sent with a report. */
class ReportFileDownload
{
    public function __invoke(Request $request, int $report): StreamedResponse
    {
        abort_unless($request->user() instanceof User && $request->user()->canAdminister('reports.view'), 403);
        $record = Report::query()->findOrFail($report);
        abort_unless($record->screenshot_path !== null && Storage::disk('local')->exists($record->screenshot_path), 404);

        return Storage::disk('local')->download($record->screenshot_path);
    }
}
