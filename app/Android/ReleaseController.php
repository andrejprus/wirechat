<?php

namespace App\Android;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** What the Android app asks for its updates. Open to everybody, without a session. */
class ReleaseController
{
    public function __construct(private readonly Release $release) {}

    public function show(): JsonResponse
    {
        $release = $this->release->current();

        return $release === null ? $this->missing() : response()->json($release, headers: ['Cache-Control' => 'no-store']);
    }

    public function download(): BinaryFileResponse|JsonResponse
    {
        if ($this->release->current() === null) {
            return $this->missing();
        }

        return response()->download($this->release->apk(), 'Wirechat.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** No error page: it would have neither the language nor the account of the visitor. */
    private function missing(): JsonResponse
    {
        return response()->json(['message' => 'Not Found'], 404, ['Cache-Control' => 'no-store']);
    }
}
