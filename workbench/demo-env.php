<?php

/*
 * Settings of the local SQLite demo (https://wirechat.test). Loaded by
 * public/index.php and workbench/scripts/testbench.sh, never by the tests.
 */

$root = dirname(__DIR__);

// A random key, generated once into a git-ignored file.
$demoKey = static function (string $file): string {
    if (! is_file($file) || filesize($file) === 0) {
        is_dir(dirname($file)) || mkdir(dirname($file), 0755, true);
        $draft = $file.'.'.getmypid();
        touch($draft);
        chmod($draft, 0600);
        file_put_contents($draft, 'base64:'.base64_encode(random_bytes(32)));
        // Fails when another request wrote the key first, which then wins.
        @link($draft, $file);
        unlink($draft);
    }

    return trim((string) file_get_contents($file));
};

foreach ([
    'WIRECHAT_DEMO' => 'true',
    'APP_URL' => 'https://wirechat.test',
    'APP_NAME' => 'Wirechat',
    'SESSION_SECURE_COOKIE' => 'true',
    // Mail (password reset links) goes to EnvKit's Mailpit, never further.
    'MAIL_MAILER' => 'smtp',
    'MAIL_HOST' => '127.0.0.1',
    'MAIL_PORT' => '1025',
    'MAIL_FROM_ADDRESS' => 'demo@wirechat.test',
    'MAIL_FROM_NAME' => 'Wirechat',
    // Web requests get no key from Testbench on their own.
    'APP_KEY' => $demoKey($root.'/workbench/storage/demo-app.key'),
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
unset($root, $key, $value, $demoKey);
