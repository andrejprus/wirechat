<?php

declare(strict_types=1);

namespace App\Broadcasting;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class AuthorizeChannel
{
    public function __invoke(Request $request): Response
    {
        $origins = $request->headers->all('origin');
        $socket = $request->input('socket_id');

        if (count($origins) !== 1 || ! ReverbAccess::acceptsOrigin($origins[0])
            || $request->query->count() !== 0 || $request->hasAny(['callback', 'channel_data', 'auth', 'user_id'])
            || ! is_string($socket) || ! preg_match('/\A[1-9][0-9]{0,9}\.[1-9][0-9]{0,9}\z/', $socket)
            || ! ReverbAccess::acceptsChannel($request->input('channel_name'))) {
            return response('', 403);
        }

        try {
            // Use Laravel's registered channel policies and native signing.
            $grant = Broadcast::auth($request);
        } catch (AccessDeniedHttpException) {
            return response('', 403);
        }

        return response()->json($grant, headers: ['Cache-Control' => 'private, no-store']);
    }
}
