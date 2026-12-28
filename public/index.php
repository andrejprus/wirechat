<?php

/*
 * Front controller of the application (EnvKit or `php artisan serve`).
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

// Notices raised before Laravel handles errors go to the log, never into a page.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
// Which PHP answers is nobody's business.
header_remove('X-Powered-By');

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
