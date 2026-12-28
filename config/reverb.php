<?php

declare(strict_types=1);

use App\Broadcasting\ReverbAccess;

// Keep the public site separate from the loopback address PHP publishes to.
$origin = ReverbAccess::siteOrigin((string) env('APP_URL', ''));
$id = env('REVERB_APP_ID');
$key = env('REVERB_APP_KEY');
$secret = env('REVERB_APP_SECRET');
$configured = env('BROADCAST_CONNECTION') === 'reverb' && $origin !== null
    && is_string($id) && trim($id) !== ''
    && is_string($key) && trim($key) !== ''
    && is_string($secret) && strlen(trim($secret)) >= 16
    && $secret !== $key && $secret !== $id;

// Empty, negative and zero values must not silently remove a limit.
$limit = static fn (string $name, int $default): int => filter_var(
    env($name, $default), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]
) ?: $default;

return [
    'default' => 'reverb',
    'site_origin' => $origin,
    'subscribe_timeout' => $limit('REVERB_SUBSCRIBE_TIMEOUT', 30),
    'auth_per_minute' => $limit('REVERB_AUTH_PER_MINUTE', 120),
    'auth_per_ip' => $limit('REVERB_AUTH_PER_IP', 600),
    // How often open sockets are checked against their session.
    'revalidate_seconds' => $limit('REVERB_REVALIDATE_SECONDS', 60),
    // Tabs, widgets and phones of one account together.
    'max_connections_per_account' => $limit('REVERB_MAX_CONNECTIONS_PER_ACCOUNT', 20),

    'servers' => [
        'reverb' => [
            'host' => env('REVERB_SERVER_HOST', '127.0.0.1'),
            'port' => env('REVERB_SERVER_PORT', 8080),
            'path' => env('REVERB_SERVER_PATH', ''),
            'hostname' => env('REVERB_HOST'),
            'options' => ['tls' => []],
            'max_request_size' => $limit('REVERB_MAX_REQUEST_SIZE', 10_000),
            'scaling' => [
                'enabled' => env('REVERB_SCALING_ENABLED', false),
                'channel' => env('REVERB_SCALING_CHANNEL', 'reverb'),
                'server' => [
                    'url' => env('REDIS_URL'),
                    'host' => env('REDIS_HOST', '127.0.0.1'),
                    'port' => env('REDIS_PORT', 6379),
                    'username' => env('REDIS_USERNAME'),
                    'password' => env('REDIS_PASSWORD'),
                    'database' => env('REDIS_DB', '0'),
                    'timeout' => env('REDIS_TIMEOUT', 60),
                ],
            ],
            'pulse_ingest_interval' => env('REVERB_PULSE_INGEST_INTERVAL', 15),
            'telescope_ingest_interval' => env('REVERB_TELESCOPE_INGEST_INTERVAL', 15),
        ],
    ],

    'apps' => [
        'provider' => 'config',
        'apps' => $configured ? [[
            'app_id' => $id,
            'key' => $key,
            'secret' => $secret,
            'options' => [
                'host' => env('REVERB_HOST'),
                'port' => env('REVERB_PORT', 443),
                'scheme' => env('REVERB_SCHEME', 'https'),
                'useTLS' => env('REVERB_SCHEME', 'https') === 'https',
            ],
            'allowed_origins' => [parse_url($origin, PHP_URL_HOST)],
            'ping_interval' => $limit('REVERB_APP_PING_INTERVAL', 60),
            'activity_timeout' => $limit('REVERB_APP_ACTIVITY_TIMEOUT', 30),
            'max_connections' => $limit('REVERB_APP_MAX_CONNECTIONS', 512),
            'max_channels_per_connection' => $limit('REVERB_APP_MAX_CHANNELS_PER_CONNECTION', 32),
            'max_message_size' => $limit('REVERB_APP_MAX_MESSAGE_SIZE', 4096),
            'accept_client_events_from' => 'none',
            'rate_limiting' => [
                'enabled' => true,
                'max_attempts' => $limit('REVERB_APP_RATE_LIMIT_MAX_ATTEMPTS', 120),
                'decay_seconds' => $limit('REVERB_APP_RATE_LIMIT_DECAY_SECONDS', 60),
                'terminate_on_limit' => true,
            ],
        ]] : [],
    ],
];
