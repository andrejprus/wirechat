<?php

/*
 * The application around the package. The tests do not boot it, they run on
 * Orchestra Testbench.
 */

use App\Application;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Console\Kernel;

require_once __DIR__.'/autoload.php';

// The provider registers the package commands. Scanning this shared folder
// again would load them as App\Console\Commands.
Kernel::alwaysUseDiscoveredCommands(static fn (): array => []);

// routes/web.php and routes/channels.php belong to the package, which loads them itself.
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/app.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global, so that error pages and file responses carry them too.
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Passwords are left out already. A reset token and a second-step code
        // must not wait in the session with the rest of a refused form either.
        $exceptions->dontFlash(['token', 'code']);
    })->create();
