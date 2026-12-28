<?php

namespace App\Moderation;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The file kept with a case. The route lets administrators in only. */
class EvidenceDownload
{
    public function __invoke(int $case): StreamedResponse
    {
        $restriction = Restriction::query()->findOrFail($case);
        abort_unless($restriction->evidence_path !== null && Storage::disk('local')->exists($restriction->evidence_path), 404);

        return Storage::disk('local')->download($restriction->evidence_path, $restriction->evidence_name);
    }
}
