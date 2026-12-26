<?php

/*
 * The application around the package. The tests do not boot it, they run on
 * Orchestra Testbench.
 */

use App\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

require_once __DIR__.'/autoload.php';

// routes/web.php and routes/channels.php belong to the package, which loads them itself.
$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/app.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

// lang/ holds the package's translations, not the application's.
$app->useLangPath(dirname(__DIR__).'/resources/app/lang');

return $app;
