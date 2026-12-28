<?php

declare(strict_types=1);

namespace App\Broadcasting;

use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Pusher\PusherException;

use function Illuminate\Support\defer;

/** Reverb's user termination API targets one login, including all its tabs. */
final class ReverbSession
{
    private const string SESSION = 'reverb-session:';

    private const string REVOKED = 'reverb-revoked:';

    public static function grantData(string $sessionId, string $account, string $socket, string $channel): string
    {
        $identity = self::identity(hash('sha256', $sessionId));

        // Lets the Reverb process ask whether this login still exists. The
        // session ID stays on the server, encrypted.
        Cache::put(self::SESSION.$identity, Crypt::encryptString($sessionId), now()->addWeek());

        $grant = [
            'user_id' => $identity,
            'account' => substr(hash_hmac('sha256', $account, (string) config('app.key')), 0, 32),
            'issued_at' => (int) (microtime(true) * 1_000_000),
            'expires_at' => time() + config('reverb.subscribe_timeout'),
        ];

        return json_encode($grant + ['proof' => self::proof($socket, $channel, $grant)], JSON_THROW_ON_ERROR);
    }

    /**
     * Whether the application itself wrote this grant for this socket and channel.
     * The signature of the channel alone only shows knowledge of the server's secret.
     */
    public static function proven(?string $data, string $socket, string $channel): bool
    {
        $grant = json_decode((string) $data, true, 3);

        return is_string($grant['proof'] ?? null) && is_string($grant['user_id'] ?? null) && is_string($grant['account'] ?? null)
            && is_int($grant['issued_at'] ?? null) && is_int($grant['expires_at'] ?? null)
            && hash_equals(self::proof($socket, $channel, $grant), $grant['proof']);
    }

    /** @param  array{user_id: string, account: string, issued_at: int, expires_at: int}  $grant */
    private static function proof(string $socket, string $channel, array $grant): string
    {
        $signed = implode('|', ['wirechat-grant', $socket, $channel, $grant['user_id'], $grant['account'], $grant['issued_at'], $grant['expires_at']]);

        return substr(hash_hmac('sha256', $signed, (string) config('app.key')), 0, 32);
    }

    /** Whether this login was ended, or lost access, after the grant was signed. */
    public static function revokedSince(string $identity, int $issuedAt): bool
    {
        return (int) Cache::get(self::REVOKED.$identity, 0) >= $issuedAt;
    }

    /**
     * False once the session behind a socket has expired or been destroyed.
     * Reading a session does not extend its life.
     */
    public static function alive(string $identity): bool
    {
        $encrypted = Cache::get(self::SESSION.$identity);

        if (! is_string($encrypted)) {
            return false;
        }

        return app('session')->driver()->getHandler()->read(Crypt::decryptString($encrypted)) !== '';
    }

    /** The native private channel checks the signature over this exact string. */
    public static function grantIdentity(?string $data): ?string
    {
        if ($data === null || strlen($data) > 256) {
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
        // Refuses a grant signed before now that has not been used yet, and lets
        // the Reverb process close the socket should the call below fail.
        Cache::put(self::REVOKED.$id, (int) (microtime(true) * 1_000_000), now()->addDay());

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
