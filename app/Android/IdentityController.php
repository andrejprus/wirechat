<?php

declare(strict_types=1);

namespace App\Android;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Lets the Android app tell this server from any other. Open to everybody, without a session. */
class IdentityController
{
    public function __construct(private readonly ServerIdentity $identity) {}

    public function sign(Request $request): JsonResponse
    {
        $nonce = $request->query('nonce');

        if (! is_string($nonce) || preg_match('/^[0-9a-f]{64}$/D', $nonce) !== 1) {
            return $this->answer(['message' => 'Bad Request'], 400);
        }

        $signature = $this->identity->sign($nonce);

        return $signature === null ? $this->unavailable() : $this->answer(['signature' => $signature]);
    }

    /** What a build of the app takes along. */
    public function key(): JsonResponse
    {
        $key = $this->identity->publicKey();

        return $key === null ? $this->unavailable() : $this->answer(['key' => $key]);
    }

    /** A server error to the app, not a verdict: it cannot prove anything right now. */
    private function unavailable(): JsonResponse
    {
        return $this->answer(['message' => 'Service Unavailable'], 503);
    }

    /** @param array<string, string> $body */
    private function answer(array $body, int $status = 200): JsonResponse
    {
        return response()->json($body, $status, ['Cache-Control' => 'no-store']);
    }
}
