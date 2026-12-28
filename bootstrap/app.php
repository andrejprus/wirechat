<?php

/*
 * The application around the package.
 */

use App\Application;
use App\Http\Middleware\CompressLivewireUpdates;
use App\Http\Middleware\RequireAppUpdate;
use App\Http\Middleware\SecurityHeaders;
use App\Moderation\ViewerZone;
use App\Security\AppKeyFile;
use App\Security\QueryErrorLog;
use Illuminate\Database\ConcurrencyErrorDetector;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Console\Kernel;
use Illuminate\View\Middleware\ShareErrorsFromSession;

require_once __DIR__.'/autoload.php';

// The provider registers the package commands. Scanning this shared folder
// again would load them as App\Console\Commands.
Kernel::alwaysUseDiscoveredCommands(static fn (): array => []);

// routes/web.php and routes/channels.php belong to the package, which loads them itself.
$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/app.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Written by the browser itself, so not encrypted; ViewerZone checks it.
        $middleware->encryptCookies(except: [ViewerZone::COOKIE]);
        // Global, so that error pages and file responses carry them too.
        $middleware->append(SecurityHeaders::class);
        // Outermost, so that it compresses the reply as it leaves.
        $middleware->prepend(CompressLivewireUpdates::class);
        // An outdated Android app stops here: the language is known by now, and
        // neither sign-in nor maintenance mode has answered in its place.
        $middleware->web(append: [RequireAppUpdate::class]);
        $middleware->appendToPriorityList(ShareErrorsFromSession::class, RequireAppUpdate::class);
        // The updates stay available under `php artisan down`.
        $middleware->preventRequestsDuringMaintenance(except: ['android/release', 'android/Wirechat.apk', 'android/identity', 'android/identity/key']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Passwords are left out already. A reset token and a second-step code
        // must not wait in the session with the rest of a refused form either.
        $exceptions->dontFlash(['token', 'code']);
        // The values of a failed query stay out of the log.
        $exceptions->report(QueryErrorLog::report(...));

        // Another writer held the database for longer than the busy timeout. The
        // lock at the start of a transaction throws PDOException, a statement its
        // subclass QueryException.
        $exceptions->render(static fn (PDOException $e) => (new ConcurrencyErrorDetector)->causedByConcurrencyError($e)
            ? response('', 503, ['Retry-After' => '2'])
            : null);
    })->create();

$app->afterBootstrapping(LoadConfiguration::class, AppKeyFile::apply(...));

return $app;
