<?php

declare(strict_types=1);

namespace App\Broadcasting;

use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;
use Pusher\PusherException;

use function Illuminate\Support\defer;

/** Reverb's user termination API targets one login, including all its tabs. */
final class ReverbSession
{
    public static function grantData(string $sessionId): string
    {
        return json_encode([
            'user_id' => self::identity(hash('sha256', $sessionId)),
            'expires_at' => time() + config('reverb.subscribe_timeout'),
        ], JSON_THROW_ON_ERROR);
    }

    /** The native private channel checks the signature over this exact string. */
    public static function grantIdentity(?string $data): ?string
    {
        if ($data === null || strlen($data) > 160) {
            return null;
        }

        $grant = json_decode($data, true, 3);
        $id = $grant['user_id'] ?? null;
        $expires = $grant['expires_at'] ?? null;

        return is_string($id) && preg_match('/\A[a-f0-9]{64}\z/', $id) && is_int($expires) && $expires > time()
            ? $id : null;
    }

    public static function revoke(string $sessionToken): void
    {
        if (config('broadcasting.default') !== 'reverb') {
            return;
        }

        $id = self::identity($sessionToken);
        $terminate = static function () use ($id): void {
            try {
                $broadcaster = Broadcast::connection('reverb');
                if ($broadcaster instanceof PusherBroadcaster) {
                    $broadcaster->getPusher()->terminateUserConnections($id);
                }
            } catch (GuzzleException|PusherException) {
                // Never expose the signed URL or prevent local sign-out.
                Log::warning('Reverb session disconnect failed.');
            }
        };

        if (app()->runningInConsole()) {
            $terminate();
        } else {
            // End the HTTP session before Echo can try to reconnect.
            defer($terminate)->always();
        }
    }

    private static function identity(string $sessionToken): string
    {
        // SessionRegistry stores a digest. Neither the session ID nor the
        // registry token belongs in a browser-visible channel grant.
        return hash('sha256', 'wirechat-reverb:'.$sessionToken);
    }
}
