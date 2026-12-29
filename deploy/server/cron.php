<?php

/*
 * wc-deploy: https://<site>/cron/run, asked every minute by the cron job of the hosting
 * panel, written by deploy/deploy.py. The host has no shell and may refuse to start
 * programs: what `schedule:run` does happens here, in this one request. It takes nothing
 * from the request and answers nothing.
 */

use Illuminate\Console\Application as Artisan;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Carbon;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Str;

ini_set('display_errors', '0');
ini_set('log_errors', '1');
header_remove('X-Powered-By');
header('Cache-Control: no-store');
http_response_code(204);

$base = __DIR__.'/__BASE__';

$updating = static function () use ($base): bool {
    clearstatcache();

    return is_file($base.'/storage/framework/maintenance.php') || is_file($base.'/storage/framework/down');
};

// Nothing while the site is updated, and nothing before its data has arrived.
if ($updating() || ! is_file($base.'/database/database.sqlite')) {
    exit;
}

// One run a minute: the first request of a minute takes it.
$minute = (string) intdiv(time(), 60);
$claim = fopen($base.'/.deploy/cron.minute', 'c+');

if ($claim === false || ! flock($claim, LOCK_EX | LOCK_NB) || stream_get_contents($claim) === $minute) {
    exit;
}

ftruncate($claim, 0);
rewind($claim);
fwrite($claim, $minute);
fclose($claim);

// Held while the tasks run: a deploy waits for it before it replaces the files. Taken
// first and asked again after, so that no run slips past a deploy that has just begun.
$running = fopen($base.'/.deploy/cron.lock', 'c');

if ($running === false || ! flock($running, LOCK_SH | LOCK_NB) || $updating()) {
    exit;
}

if (function_exists('ignore_user_abort')) {
    ignore_user_abort(true);
}

if (function_exists('set_time_limit')) {
    @set_time_limit(3600);
}

// The caller is answered at once; the tasks may take minutes.
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
} elseif (function_exists('litespeed_finish_request')) {
    litespeed_finish_request();
} else {
    flush();
}

// Console commands and the schedule load only when Laravel takes this for the console, as
// in the runner of a deploy. A console reads `argv`, which here would come from the query.
$_ENV['APP_RUNNING_IN_CONSOLE'] = $_SERVER['APP_RUNNING_IN_CONSOLE'] = 'true';
$_SERVER['argv'] = ['artisan'];
$_SERVER['argc'] = 1;
$_SERVER['QUERY_STRING'] = '';
$_GET = $_POST = $_REQUEST = $_COOKIE = [];
defined('STDIN') || define('STDIN', fopen('php://memory', 'r'));
defined('STDOUT') || define('STDOUT', fopen('php://memory', 'w'));
defined('STDERR') || define('STDERR', fopen('php://memory', 'w'));

require $base.'/vendor/autoload.php';

/** @var Application $app */
$app = require $base.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

// A fatal error, such as the time limit, skips `finally`: the task would stay taken for a day.
$holding = null;
register_shutdown_function(static function () use (&$holding): void {
    $holding?->mutex->forget($holding);
});

// What is due is asked of the minute this run took. Loading the application may cross into
// the next one, whose own request runs that: a task of this minute would be left out.
Carbon::setTestNow(Carbon::createFromTimestamp((int) $minute * 60, date_default_timezone_get()));
$due = $app->make(Schedule::class)->dueEvents($app);
Carbon::setTestNow();

// The long one last: the monthly GeoIP download and import take minutes.
$due = $due->sortBy(static fn (Event $event): int => str_contains((string) $event->command, ' geoip:update') ? 1 : 0);

foreach ($due as $event) {
    // A deploy has begun: what is left waits for a later run.
    if ($updating()) {
        break;
    }

    try {
        if (! $event->filtersPass($app)) {
            continue;
        }

        if ($event instanceof CallbackEvent) {
            $holding = $event;
            $event->run($app);
        } elseif (! $event->shouldSkipDueToOverlapping()) {
            // A command is run here instead of in a program of its own, with the same guard.
            $holding = $event;
            $code = 1;

            try {
                $event->callBeforeCallbacks($app);
                $code = $kernel->call(Str::after($event->command, Artisan::artisanBinary().' ').' --no-interaction');
            } finally {
                $event->finish($app, $code);
            }
        }
    } catch (Throwable $error) {
        report($error);
    }

    $holding = null;
}

// What a task put off until the end, such as a job of the deferred queue.
$app->make(DeferredCallbackCollection::class)->invoke();
$app->terminate();

file_put_contents($base.'/.deploy/cron.done', $minute);
