<?php

/*
 * Front controller of the local demo: serves the Testbench workbench through
 * a regular web server (EnvKit) instead of `testbench serve`.
 */

use Illuminate\Http\Request;

// Notices raised before Laravel handles errors go to the log, never into a page.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

define('LARAVEL_START', microtime(true));
define('TESTBENCH_WORKING_PATH', dirname(__DIR__));

require __DIR__.'/../workbench/demo-env.php';
require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../vendor/orchestra/testbench-core/laravel/bootstrap/app.php';

$app->handleRequest(Request::capture());
