<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Test-only loopback router. Serve the real routes and public assets from a
 * disposable app directory, without changing public/storage on the host.
 */
$dir = getenv('WIRECHAT_BROWSER_FIXTURE');
if (! in_array(PHP_SAPI, ['cli', 'cli-server'], true) || getenv('APP_ENV') !== 'testing'
    || ! $dir || ! preg_match('/^wc-browser-[A-Za-z0-9]+$/D', basename($dir))
    || realpath(dirname($dir)) !== realpath(sys_get_temp_dir())
    || ! is_file($dir.'/test.sqlite') || getenv('DB_DATABASE') !== $dir.'/test.sqlite') {
    exit(1);
}
if (PHP_SAPI === 'cli-server' && is_file($dir.'/public'.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$project = dirname(__DIR__, 4);
require $project.'/vendor/autoload.php';
$app = require $project.'/bootstrap/app.php';
$app->usePublicPath($dir.'/public');
if (PHP_SAPI === 'cli') {
    $app->make(Kernel::class)->bootstrap();
    if (! $app->environment('testing') || DB::connection()->getDriverName() !== 'sqlite'
        || DB::connection()->getDatabaseName() !== $dir.'/test.sqlite' || storage_path() !== $dir.'/storage'
        || config('filesystems.disks.public.root') !== $dir.'/storage/app/public'
        || config('filesystems.disks.local.root') !== $dir.'/storage/app/private') {
        exit(1);
    }
    exit(0);
}
$app->handleRequest(Request::capture());
