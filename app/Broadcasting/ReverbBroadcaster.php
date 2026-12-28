<?php

declare(strict_types=1);

namespace App\Broadcasting;

use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ReverbBroadcaster extends PusherBroadcaster
{
    /** Laravel has authorized the channel. Sign the socket, channel and login together. */
    #[\Override]
    public function validAuthenticationResponse($request, $result)
    {
        $user = $request->user();

        if (! $request->hasSession() || $user === null || ! ReverbAccess::acceptsChannel($request->channel_name)) {
            throw new AccessDeniedHttpException;
        }

        $grant = ReverbSession::grantData(
            $request->session()->getId(), $user::class.':'.$user->getAuthIdentifier(), $request->socket_id, $request->channel_name,
        );

        return $this->decodePusherResponse($request, $this->getPusher()->authorizeChannel($request->channel_name, $request->socket_id, $grant));
    }
}
