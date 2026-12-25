<?php

/*
 * Settings of the local SQLite demo (https://wirechat.test). Loaded by
 * public/index.php and workbench/scripts/testbench.sh, never by the tests.
 */

$root = dirname(__DIR__);

foreach ([
    'WIRECHAT_DEMO' => 'true',
    'APP_URL' => 'https://wirechat.test',
    // Testbench's public default key; web requests do not get it on their own.
    'APP_KEY' => 'AckfSECXIvnK5r28GVIWUAxmbBSjTsmF',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => $root.'/workbench/database/database.sqlite',
    'SESSION_DRIVER' => 'file',
    'CACHE_STORE' => 'file',
    'QUEUE_CONNECTION' => 'sync',
    'BROADCAST_CONNECTION' => 'reverb',
    // Reverb (WebSocket server written in PHP), on loopback only. PHP publishes
    // to it directly; browsers reach it through the site's /app/ proxy route.
    'REVERB_APP_ID' => 'wirechat-demo',
    'REVERB_APP_KEY' => 'wirechat-demo-key',
    'REVERB_APP_SECRET' => 'wirechat-demo-secret',
    'REVERB_HOST' => '127.0.0.1',
    'REVERB_PORT' => '8391',
    'REVERB_SCHEME' => 'http',
    'REVERB_SERVER_HOST' => '127.0.0.1',
    'REVERB_SERVER_PORT' => '8391',
    'VIEW_COMPILED_PATH' => $root.'/workbench/storage/views',
] as $key => $value) {
    putenv("{$key}={$value}");
    $_ENV[$key] = $_SERVER[$key] = $value;
}

is_dir($_ENV['VIEW_COMPILED_PATH']) || mkdir($_ENV['VIEW_COMPILED_PATH'], 0755, true);
unset($root, $key, $value);
