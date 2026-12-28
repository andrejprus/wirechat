<?php

declare(strict_types=1);

namespace App\Broadcasting;

use Wirechat\Wirechat\PanelRegistry;

/** The WebSocket handshake and the HTTP grant must agree on the same site. */
final class ReverbAccess
{
    public static function siteOrigin(string $url): ?string
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $port = $parts['port'] ?? null;

        if ($host === '' || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || $port === 0 || ! (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || $host === '[::1]')) {
            return null;
        }

        // Local browser fixtures use a random loopback port. A site reached
        // over the network, including the Android client, needs HTTPS.
        if ($scheme !== 'https' && ! ($scheme === 'http' && in_array($host, ['127.0.0.1', 'localhost', '[::1]'], true))) {
            return null;
        }

        $default = $scheme === 'https' ? 443 : 80;

        return $scheme.'://'.$host.($port && $port !== $default ? ':'.$port : '');
    }

    public static function acceptsOrigin(?string $origin): bool
    {
        return $origin !== null && $origin !== '' && $origin === config('reverb.site_origin');
    }

    /** Membership and morph identity remain the responsibility of routes/channels.php. */
    public static function acceptsChannel(mixed $channel): bool
    {
        if (! is_string($channel) || strlen($channel) > 164
            || ! preg_match('/\Aprivate-([a-zA-Z0-9._=-]+)\.(?:conversation\.[a-zA-Z0-9_=-]+|participant\.[a-fA-F0-9]+\.[a-zA-Z0-9_=-]+)\z/', $channel, $match)) {
            return false;
        }

        // Registry::get() can resolve a provider or fall back to the default.
        $panel = app(PanelRegistry::class)->all()[$match[1]] ?? null;

        return $panel !== null && $panel->hasBroadcasting();
    }
}
