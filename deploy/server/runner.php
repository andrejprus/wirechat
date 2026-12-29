<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Pdo\Sqlite;

/*
 * The server side of one deploy, onto an account that was emptied before it.
 * deploy/deploy.py uploads it under a random name, calls it one bounded step at a
 * time and it deletes itself at the end. The job is written into the file: a request
 * only names a step, so nothing else can be asked of it. Every step can be repeated,
 * also while an earlier request for it is still at work: a request that got no answer
 * is sent again.
 */
$job = json_decode((string) base64_decode('__JOB__'), true);
$token = $_POST['token'] ?? null;

if (! is_array($job) || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ! is_string($token)
    || ! hash_equals($job['token'], hash('sha256', $token))) {
    http_response_code(404);
    exit;
}

if (time() > $job['expires']) {
    @unlink(__FILE__);
    http_response_code(404);
    exit;
}

// A host may switch these two off; each step is short enough to live without them.
if (function_exists('ignore_user_abort')) {
    ignore_user_abort(true);
}

if (function_exists('set_time_limit')) {
    @set_time_limit(0);
}

ini_set('display_errors', '0');
header('Content-Type: application/json');
header('Cache-Control: no-store');

register_shutdown_function(static function (): void {
    $error = error_get_last();

    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        echo json_encode(['ok' => false, 'error' => 'PHP stopped: '.substr((string) strtok($error['message'], "\n"), 0, 200)]);
    }
});

function wc_must(bool $done, string $what): void
{
    if (! $done) {
        throw new RuntimeException($what);
    }
}

function wc_folder(string $path, int $mode = 0755): void
{
    if (is_dir($path) || @mkdir($path, $mode, true) || is_dir($path)) {
        return;
    }

    // The end of the path alone: what lies above it names the hosting account.
    $why = error_get_last()['message'] ?? 'no reason given';
    $where = implode('/', array_slice(explode('/', $path), -4));

    throw new RuntimeException("A folder could not be created: {$why} ({$where}).");
}

/** Writes a small file under another name first: a full disk must not leave it empty or cut short. */
function wc_replace(string $target, string $contents, string $what): void
{
    $new = $target.'.wc-new';
    $written = file_put_contents($new, $contents) === strlen($contents) && rename($new, $target);
    @unlink($new);
    wc_must($written, $what);
}

/** Deletes a file, a link or a folder with what is in it. Links are never followed. */
function wc_remove(string $path): void
{
    if (is_link($path) || is_file($path)) {
        @unlink($path);
    } elseif (is_dir($path)) {
        foreach (array_diff((array) scandir($path), ['.', '..']) as $name) {
            wc_remove($path.'/'.$name);
        }

        @rmdir($path);
    }
}

/** @return list<string> the files below a folder, relative to it */
function wc_files(string $folder, string $prefix = ''): array
{
    $found = [];

    foreach (array_diff(@scandir($folder.'/'.$prefix) ?: [], ['.', '..']) as $name) {
        $path = ltrim($prefix.'/'.$name, '/');

        if (is_dir($folder.'/'.$path)) {
            array_push($found, ...wc_files($folder, $path));
        } else {
            $found[] = $path;
        }
    }

    return $found;
}

/** @return Generator<array{string, int, int, int, string}> path, offset, size of the whole file, mode, bytes */
function wc_records(string $archive, array $member): Generator
{
    [$offset, $length, $hash] = $member;
    $packed = file_get_contents($archive, false, null, $offset, $length);
    wc_must($packed !== false && strlen($packed) === $length && hash('sha256', $packed) === $hash, 'The uploaded archive is damaged.');
    $raw = gzdecode($packed);
    wc_must($raw !== false, 'The uploaded archive cannot be unpacked.');

    for ($at = 0, $end = strlen($raw); $at < $end;) {
        $head = unpack('npath/Joffset/Jtotal/Nmode/Nsize', $raw, $at);
        $at += 26;
        $path = substr($raw, $at, $head['path']);
        $at += $head['path'];
        wc_must(! str_contains($path, "\0") && preg_match('~\A(?!/)(?!(.*/)?\.\.(/|\z)).+\z~', $path) === 1, 'The archive holds a path that is not allowed.');

        yield [$path, $head['offset'], $head['total'], $head['mode'], substr($raw, $at, $head['size'])];
        $at += $head['size'];
    }
}

function wc_write(string $target, int $offset, string $bytes): void
{
    $handle = @fopen($target, $offset === 0 ? 'wb' : 'r+b');
    wc_must($handle !== false, 'A file could not be opened for writing.');
    wc_must(fseek($handle, $offset) === 0 && fwrite($handle, $bytes) === strlen($bytes), 'A file could not be written.');
    wc_must(fclose($handle), 'A file could not be saved.');
}

/**
 * A .env with the given settings in it, each of them once. The first line that sets one is written
 * anew with the value exactly as given, a further line for the same setting is removed, one that is
 * missing is added at the end; every other byte stays. Lines are told apart as phpdotenv does it:
 * a value in double quotes may run over several of them.
 *
 * @param  array<string, string>  $settings
 */
function wc_settings(string $contents, array $settings): string
{
    // Some editors put a byte order mark first; PHP's reader of the file skips it.
    $mark = str_starts_with($contents, "\xEF\xBB\xBF") ? "\xEF\xBB\xBF" : '';
    $result = $mark;
    $missing = $settings;
    $open = false;   // inside a quoted value
    $dropped = false;   // of a setting that has just been written anew or removed

    foreach ((array) preg_split('/(?<=\n)|(?<=\r)(?!\n)/', substr($contents, strlen($mark)), -1, PREG_SPLIT_NO_EMPTY) as $line) {
        $text = rtrim($line, "\r\n");
        $quotes = preg_match_all('/(?<!\\\\)"/', str_replace('\\\\', '', $text));

        if ($open) {
            $open = $quotes === 0;
            $result .= $dropped ? '' : $line;

            continue;
        }

        $value = strpos($text, '="');
        $comment = strpos($text, '#');
        $open = $value !== false && ($comment === false || $comment > $value) && $quotes < 2;
        $dropped = false;

        // The name may stand in quotes: a line left as it is would win over the new one above it.
        if (preg_match('~\A\s*(?:export\s+)?(["\']?)([A-Z][A-Z0-9_]*)\1[ \t]*=~', $text, $match) === 1 && isset($settings[$match[2]])) {
            $result .= isset($missing[$match[2]]) ? $match[0].$settings[$match[2]].substr($line, strlen($text)) : '';
            unset($missing[$match[2]]);
            $dropped = $open;
        } else {
            $result .= $line;
        }
    }

    wc_must(! $open, 'The .env of the server has a quoted value that is never closed.');

    if ($missing !== [] && $result !== $mark && ! str_ends_with($result, "\n")) {
        $result .= "\n";
    }

    foreach ($missing as $name => $value) {
        $result .= $name.'='.$value."\n";
    }

    return $result;
}

/**
 * The settings of the .env that this run sent.
 *
 * @return array<string, string>
 */
function wc_sent(string $base, array $job): array
{
    $sent = '';

    foreach ($job['env']['members'] as $member) {
        foreach (wc_records($base.'/'.$job['env']['file'], $member) as [, , , , $bytes]) {
            $sent .= $bytes;
        }
    }

    $settings = json_decode($sent, true);
    wc_must(is_array($settings) && $settings !== [], 'The settings of this deploy did not arrive.');

    return $settings;
}

/**
 * Throws where PHP could not start with this .env once the settings are in it. Only the number
 * of a line is told: what the reader of the file says quotes its values.
 *
 * @param  array<string, string>  $settings
 */
function wc_loadable(string $contents, array $settings): void
{
    try {
        Dotenv::parse(wc_settings($contents, $settings));

        return;
    } catch (Throwable) {
        $lines = (array) preg_split('/\r\n|\n|\r/', $contents);
    }

    // The longest beginning that still reads ends just above the line at fault.
    for ($kept = count($lines) - 1; $kept > 0; $kept--) {
        try {
            Dotenv::parse(implode("\n", array_slice($lines, 0, $kept)));

            break;
        } catch (Throwable) {
        }
    }

    throw new RuntimeException('The .env of the server cannot be read: correct line '.($kept + 1).' (a quote that is not closed, or spaces in a value without quotes).');
}

/**
 * What a mail server said, without the login. It may quote the command it refused, and those of
 * signing in hold the name and the password in base64, some of them inside one word.
 *
 * @param  list<string>  $private
 */
function wc_hide(string $said, array $private): string
{
    $said = (string) preg_replace_callback('~[A-Za-z0-9+/]{4,}={0,2}~', static function (array $word) use ($private): string {
        $decoded = (string) base64_decode($word[0]);

        foreach ($private as $value) {
            if (str_contains($decoded, $value)) {
                return '***';
            }
        }

        return $word[0];
    }, $said);

    foreach ($private as $value) {
        $said = str_replace([$value, base64_encode($value)], '***', $said);
    }

    return $said;
}

/** Puts a folder in the place of the live one; what was there waits for the end. */
function wc_swap(string $from, string $to, string $aside): void
{
    if (! is_dir($from)) {
        return;
    }

    if (is_dir($to)) {
        wc_remove($aside);
        wc_folder(dirname($aside));
        wc_must(rename($to, $aside), 'A live folder could not be moved aside.');
    }

    wc_folder(dirname($to));
    wc_must(rename($from, $to), 'A new folder could not be moved into place.');
}

/** Copies through a new name, so that no request reads half a file. */
function wc_publish(string $from, string $to): void
{
    wc_folder(dirname($to));
    wc_must(copy($from, $to.'.wc-new') && rename($to.'.wc-new', $to), 'A public file could not be published.');
}

/** @return list<string> the files a Vite manifest names */
function wc_named(string $manifest): array
{
    $names = [];

    foreach ((array) json_decode((string) @file_get_contents($manifest), true) as $entry) {
        array_push($names, $entry['file'], ...($entry['css'] ?? []), ...($entry['assets'] ?? []));
    }

    return $names;
}

/** Puts the new build in place, then deletes for good every asset its manifest does not name. */
function wc_build(string $from, string $to, bool $move): void
{
    if (! is_file($from.'/manifest.json')) {
        return;
    }

    // The manifest last: it names the other files.
    $files = [...array_diff(wc_files($from), ['manifest.json']), 'manifest.json'];

    foreach ($files as $file) {
        if ($move) {
            wc_folder(dirname($to.'/'.$file));
            wc_must(rename($from.'/'.$file, $to.'/'.$file), 'A built file could not be moved into place.');
        } else {
            wc_publish($from.'/'.$file, $to.'/'.$file);
        }
    }

    // Reached only when every file is in place: a failure above deletes nothing old. The names come
    // from the manifest, not from $from: a repeated move finds there only what was not yet moved.
    $keep = array_flip(wc_named($to.'/manifest.json'));

    foreach (wc_files($to.'/assets') as $file) {
        if (! isset($keep['assets/'.$file])) {
            @unlink($to.'/assets/'.$file);
        }
    }
}

function wc_reset_cache(): void
{
    clearstatcache(true);

    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
}

/** The application, booted as its console boots it. */
function wc_application(string $base, string $web): void
{
    $_ENV['APP_RUNNING_IN_CONSOLE'] = $_SERVER['APP_RUNNING_IN_CONSOLE'] = 'true';
    defined('STDIN') || define('STDIN', fopen('php://memory', 'r'));
    defined('STDOUT') || define('STDOUT', fopen('php://memory', 'w'));
    defined('STDERR') || define('STDERR', fopen('php://memory', 'w'));
    require $base.'/vendor/autoload.php';

    /** @var Application $laravel */
    $laravel = require $base.'/bootstrap/app.php';
    $laravel->usePublicPath($web);
    $laravel->make(Kernel::class)->bootstrap();
}

$web = __DIR__;
$base = realpath($web.'/'.$job['base']);
$step = $_POST['step'] ?? '';
$index = (int) ($_POST['index'] ?? 0);
$notes = [];
// What this deploy closes the site with, until it begins to replace it.
$closed = "<?php\n// wc-deploy\nhttp_response_code(503);\nheader('Retry-After: 60');\nheader('Content-Type: text/plain; charset=utf-8');\nexit('Updating.');\n";

try {
    wc_must($base !== false, 'The application folder is not there.');

    // One step at a time, over all runs: a repeated request waits for the one still
    // at work and then finds what it has done. The file stays for good.
    $lock = fopen($base.'/.deploy/lock', 'c');
    wc_must($lock !== false && flock($lock, LOCK_EX), 'The lock of the deploy could not be taken.');
    clearstatcache(true);

    $next = $base.'/.deploy/next-'.$job['id'];
    $old = $base.'/.deploy/old-'.$job['id'];
    $maintenance = $base.'/storage/framework/maintenance.php';
    $database = $base.'/database/database.sqlite';

    if ($step === 'code') {
        // What runs that did not finish have unpacked or set aside is never used again, and a
        // full copy of the code each time would fill the space of the account.
        if ($index === 0) {
            foreach ([...(array) glob($base.'/.deploy/next-*'), ...(array) glob($base.'/.deploy/old-*')] as $leftover) {
                if (! in_array($leftover, [$next, $old], true)) {
                    wc_remove($leftover);
                }
            }
        }

        foreach (wc_records($base.'/'.$job['code']['file'], $job['code']['members'][$index]) as [$path, $offset, $total, $mode, $bytes]) {
            wc_folder(dirname($next.'/'.$path));
            wc_write($next.'/'.$path, $offset, $bytes);

            if ($offset + strlen($bytes) === $total) {
                chmod($next.'/'.$path, $mode);
            }
        }
    } elseif ($step === 'check') {
        // Before the site is closed: what would keep it from opening again.
        $file = $base.'/.env';

        if (is_file($file)) {
            require $next.'/vendor/autoload.php';
            wc_loadable((string) file_get_contents($file), wc_sent($base, $job));
        } else {
            wc_must(! is_file($database), 'The .env of the server is not there.');
        }
    } elseif ($step === 'reopen') {
        // A run that failed before it replaced anything leaves the site as it was, and open.
        if (is_file($maintenance) && file_get_contents($maintenance) === $closed) {
            wc_must(unlink($maintenance), 'The maintenance file could not be removed.');
            wc_reset_cache();
        }
    } elseif ($step === 'idle' || $step === 'maintenance') {
        if ($step === 'maintenance') {
            wc_folder(dirname($maintenance));

            // A maintenance mode somebody else switched on stays as it is.
            if (! is_file($maintenance)) {
                wc_replace($maintenance, $closed, 'The maintenance file could not be written.');
            }

            wc_reset_cache();
        }

        // A run of the scheduled tasks holds this while it works (cron.php). None starts in maintenance.
        $tasks = fopen($base.'/.deploy/cron.lock', 'c');
        wc_must($tasks !== false, 'The lock of the scheduled tasks could not be opened.');

        if (! flock($tasks, LOCK_EX | LOCK_NB)) {
            $notes[] = 'busy';
        } elseif ($step === 'maintenance') {
            // From here on the stamp of a whole run can only come from the files of this deploy.
            @unlink($base.'/.deploy/cron.done');
        }

        fclose($tasks);
    } elseif ($step === 'swap') {
        // Noted first: from here on the folders may be half old, half new, and "reopen" leaves them closed.
        if (is_file($maintenance) && file_get_contents($maintenance) === $closed) {
            wc_replace($maintenance, str_replace('// wc-deploy', '// wc-deploy swap', $closed), 'The maintenance file could not be written.');
        }

        foreach (['app', 'config', 'lang', 'routes', 'resources', 'vendor', 'database/migrations', 'database/app-migrations', 'public/brand', 'public/js', 'public/vendor'] as $folder) {
            wc_swap($next.'/'.$folder, $base.'/'.$folder, $old.'/'.$folder);
        }

        foreach (['bootstrap/app.php', 'bootstrap/autoload.php', 'bootstrap/providers.php', 'artisan', 'composer.json', 'composer.lock', 'public/index.php', 'public/wc-cron.php', 'public/sw.js', 'public/manifest.json', 'public/favicon.ico'] as $file) {
            if (is_file($next.'/'.$file)) {
                wc_folder(dirname($base.'/'.$file));
                wc_must(rename($next.'/'.$file, $base.'/'.$file), 'A new file could not be moved into place.');
            }
        }

        wc_build($next.'/public/build', $base.'/public/build', true);

        foreach (['bootstrap/cache', 'database', 'storage/app/private', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $folder) {
            wc_folder($base.'/'.$folder);
        }

        // Who is signed in lies here, and in the cached settings the passwords and keys of the .env,
        // on a host that other accounts share.
        wc_must(chmod($base.'/storage/framework/sessions', 0700), 'The folder of the sessions could not be closed.');
        wc_must(chmod($base.'/bootstrap/cache', 0700), 'The folder of the cached settings could not be closed.');

        foreach ((array) glob($base.'/bootstrap/cache/*.php') as $cached) {
            @unlink($cached);
        }

        // The web folder is not public/ of the application: it gets copies.
        if (realpath($base.'/public') !== realpath($web)) {
            foreach (['brand', 'js', 'vendor'] as $folder) {
                wc_remove($web.'/'.$folder.'.wc-new');

                foreach (wc_files($base.'/public/'.$folder) as $file) {
                    wc_publish($base.'/public/'.$folder.'/'.$file, $web.'/'.$folder.'.wc-new/'.$file);
                }

                wc_swap($web.'/'.$folder.'.wc-new', $web.'/'.$folder, $old.'/web-'.$folder);
            }

            foreach (['index.php', 'wc-cron.php', 'sw.js', 'manifest.json', 'favicon.ico'] as $file) {
                wc_publish($base.'/public/'.$file, $web.'/'.$file);
            }

            wc_build($base.'/public/build', $web.'/build', false);
        }

        wc_reset_cache();
    } elseif ($step === 'files') {
        // What this Mac sends is what stands there.
        foreach (wc_records($base.'/'.$job['files']['file'], $job['files']['members'][$index]) as [$path, $offset, $total, $mode, $bytes]) {
            wc_must(preg_match('~\A(\.env\z|keys/|storage/app/)~', $path) === 1, 'The archive holds a file that is not data.');
            $target = $base.'/'.$path;
            $part = $target.'.wc-part';

            if ($offset === 0) {
                wc_folder(dirname($target), str_starts_with($path, 'keys/') ? 0700 : 0755);
                wc_write($part, 0, $bytes);
                chmod($part, $mode);

                if (str_starts_with($path, 'keys/')) {
                    chmod(dirname($target), 0700);
                }
            } elseif (is_file($part)) {
                wc_write($part, $offset, $bytes);
            } else {
                continue;
            }

            if ($offset + strlen($bytes) === $total) {
                wc_must(rename($part, $target), 'A data file could not be saved.');
            }
        }
    } elseif ($step === 'database') {
        // One part a request. A file of parts goes once its last one is in place, so that the
        // account never holds the whole database twice.
        [$file, $offset, $length, $hash, $end] = $job['database']['members'][$index];
        $part = $database.'.wc-part';
        $archive = $base.'/'.$file;
        clearstatcache(true);

        if (! is_file($archive)) {
            // Asked again after the answer was lost.
            wc_must(is_file($part) && filesize($part) >= $end, 'A part of the database is gone.');
        } else {
            wc_folder(dirname($database));

            foreach (wc_records($archive, [$offset, $length, $hash]) as [, $at, , , $bytes]) {
                clearstatcache(true);
                wc_must($at === 0 || (is_file($part) && filesize($part) >= $at), 'An earlier part of the database is missing.');
                wc_write($part, $at, $bytes);
                chmod($part, 0600);
            }

            if (($job['database']['members'][$index + 1][0] ?? null) !== $file) {
                wc_must(unlink($archive), 'A part of the database could not be removed.');
            }
        }
    } elseif ($step === 'database-finish') {
        $part = $database.'.wc-part';
        clearstatcache(true);

        if (is_file($part)) {
            wc_must(filesize($part) === $job['database']['size'] && hash_file('sha256', $part) === $job['database']['sha256'], 'The database did not arrive unchanged.');
            // Never with the flag that creates: a file that is gone must not come back empty.
            $connection = new PDO('sqlite:'.$part, options: [Sqlite::ATTR_OPEN_FLAGS => Sqlite::OPEN_READWRITE]);
            $verdict = $connection->query('PRAGMA quick_check')->fetchColumn();
            $connection = null;
            wc_must($verdict === 'ok', 'The database failed its integrity check.');

            // Nothing left over from another database may sit beside this one.
            foreach (['-wal', '-shm', '-journal'] as $suffix) {
                @unlink($part.$suffix);
                @unlink($database.$suffix);
            }

            clearstatcache(true);
            wc_must(filesize($part) === $job['database']['size'], 'The database changed while it was checked.');
            wc_must(rename($part, $database), 'The database could not be moved into place.');
        } else {
            // Asked again after the answer was lost.
            wc_must(is_file($database) && hash_file('sha256', $database) === $job['database']['sha256'], 'The database did not arrive.');
        }
    } elseif ($step === 'env') {
        // The settings the deploy owns, on every run. No value is ever echoed.
        $file = $base.'/.env';
        $settings = wc_sent($base, $job);
        $before = is_file($file) ? file_get_contents($file) : false;
        wc_must($before !== false, 'The .env of the server is not there.');
        $after = wc_settings($before, $settings);

        // One that a run which died here left behind holds the whole file.
        $new = $file.'.wc-new';
        @unlink($new);

        if ($after !== $before) {
            // Closed to others before it holds anything, and in place in one step.
            $written = touch($new) && chmod($new, 0600) && file_put_contents($new, $after) === strlen($after) && rename($new, $file);
            @unlink($new);
            wc_must($written, 'The .env of the server could not be written.');
        }

        wc_must(chmod($file, 0600), 'The .env of the server could not be closed.');
    } elseif ($step === 'finish') {
        // Migrating a missing database would create an empty one, which would then pass for the data.
        wc_must(is_file($database), 'The database is not there.');
        $tables = (new PDO('sqlite:'.$database, options: [Sqlite::ATTR_OPEN_FLAGS => Sqlite::OPEN_READWRITE]))->query("select count(*) from sqlite_master where type = 'table' and name = 'users'")->fetchColumn();
        wc_must((int) $tables === 1, 'The database has no accounts table.');

        wc_application($base, $web);

        // A request that was running can write an ended session back, and what says
        // that it was ended is in the cache that is emptied below.
        foreach ((array) glob($base.'/storage/framework/sessions/*') as $session) {
            if (Cache::has('session-ended:'.hash('sha256', basename($session)))) {
                @unlink($session);
            }
        }

        foreach (['migrate' => ['--force' => true], 'optimize:clear' => [], 'config:cache' => [], 'route:cache' => [], 'view:cache' => []] as $command => $options) {
            wc_must(Artisan::call($command, $options + ['--no-interaction' => true]) === 0, 'artisan '.$command.' failed.');
        }

        $link = $web.'/storage';

        if (! is_link($link) && ! file_exists($link) && (! function_exists('symlink') || ! @symlink($base.'/storage/app/public', $link))) {
            $notes[] = 'storage-link';
        }

        if (is_file($maintenance) && str_contains((string) file_get_contents($maintenance), 'wc-deploy')) {
            @unlink($maintenance);
        }

        foreach ([...(array) glob($base.'/.deploy/next-*'), ...(array) glob($base.'/.deploy/old-*')] as $leftover) {
            wc_remove($leftover);
        }

        foreach ((array) glob($base.'/.deploy/*.pack') as $archive) {
            @unlink($archive);
        }

        wc_reset_cache();

        // Where SMTP is set up a check of the mail follows, and it removes this script.
        if (empty($job['mail'])) {
            @unlink(__FILE__);
        }
    } elseif ($step === 'mail') {
        // The SMTP connection as the application is now configured: opened, signed in to and closed
        // again. No letter is sent, and a server that refuses stops nothing: its reason is the answer.
        $private = [];

        try {
            wc_application($base, $web);
            $private = array_filter([(string) config('mail.mailers.smtp.password'), (string) config('mail.mailers.smtp.username')]);
            $transport = Mail::mailer('smtp')->getSymfonyTransport();
            $transport->getStream()->setTimeout(20);
            $transport->start();
            // A server that offers no AUTH is connected to without signing in.
            $signedIn = array_key_exists('AUTH', (new ReflectionMethod($transport, 'getCapabilities'))->invoke($transport));
            $transport->stop();
            $notes[] = $signedIn ? 'mail-works' : 'The mail server offered no sign-in on this connection.';
        } catch (Throwable $error) {
            $said = wc_hide($error->getMessage(), array_values($private));

            $notes[] = substr((string) preg_replace('/\s+/', ' ', $said), 0, 300);
        }

        @unlink(__FILE__);
    } else {
        throw new RuntimeException('Unknown step.');
    }

    echo json_encode(['ok' => true, 'notes' => $notes], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    // PHP names a quota in the warning before a failure, not in the failure itself.
    $said = $error->getMessage().' '.(error_get_last()['message'] ?? '');

    // A query error quotes the values it was given, so only its kind is told.
    echo json_encode(['ok' => false, 'full' => preg_match('~quota|no space left|disk( is)? full|errno=(28|122)\b~i', $said) === 1, 'error' => $error instanceof PDOException
        ? $error::class.' '.$error->getCode()
        : substr($error::class.': '.$error->getMessage(), 0, 300)]);
}
