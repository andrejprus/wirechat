<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Support\FileName;

/** The file kept with a case, for those who may see whom the case is about. */
class EvidenceDownload
{
    public function __invoke(Request $request, int $case): StreamedResponse
    {
        $restriction = Restriction::query()->findOrFail($case);
        $right = $restriction->subject_type === 'group' ? 'groups.view' : 'users.view';
        abort_unless($request->user() instanceof User && $request->user()->canAdminister($right), 403);
        abort_unless($restriction->evidence_path !== null && Storage::disk('local')->exists($restriction->evidence_path), 404);

        return Storage::disk('local')->download($restriction->evidence_path, FileName::safe((string) $restriction->evidence_name, null, $restriction->evidence_path));
    }
}
