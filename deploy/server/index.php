<?php

/*
 * wc-deploy: the front controller on the server, written by deploy/deploy.py.
 * The web folder need not be public/ of the application.
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

ini_set('display_errors', '0');
ini_set('log_errors', '1');
header_remove('X-Powered-By');

define('LARAVEL_START', microtime(true));

$base = __DIR__.'/__BASE__';

if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $base.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
