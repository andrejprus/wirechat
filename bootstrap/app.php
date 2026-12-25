<?php

/*
 * The demo application of the package. The tests do not boot it, they run on
 * Orchestra Testbench.
 */

use App\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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
$app->useLangPath(dirname(__DIR__).'/resources/demo/lang');

return $app;
