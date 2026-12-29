<?php

declare(strict_types=1);

/*
 * wc-deploy: empties the folder this file lies in, before everything is uploaded again.
 * deploy/deploy.py puts it there under a random name and asks it with a secret, again
 * and again while it answers that more is left; it deletes itself with the last answer.
 * While a run of the scheduled tasks is at work it deletes nothing and answers busy.
 * Nothing outside its own folder is deleted, and no link is followed: a link itself goes.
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

// A host may switch these two off; each request is short enough to live without them.
if (function_exists('ignore_user_abort')) {
    ignore_user_abort(true);
}

if (function_exists('set_time_limit')) {
    @set_time_limit(0);
}

ini_set('display_errors', '0');
header('Content-Type: application/json');
header('Cache-Control: no-store');

/** A path below the folder, or null where the way to it leads out of it or through a link. */
function wc_below(string $root, string $name): ?string
{
    $path = $root;

    foreach (explode('/', $name) as $depth => $part) {
        if (in_array($part, ['', '.', '..'], true) || ($depth > 0 && is_link($path))) {
            return null;
        }

        $path .= '/'.$part;
    }

    return $path;
}

/**
 * Deletes a file, a link, or a folder with what is in it. False once the share of this
 * request is used up. What may not be removed is left for the FTP listing to find.
 *
 * @param  array<string, true>  $keep
 */
function wc_wipe(string $path, array $keep, int $until, int $most, int &$removed): bool
{
    if (isset($keep[$path])) {
        return true;
    }

    if ($removed >= $most || time() >= $until) {
        return false;
    }

    if (is_link($path) || ! is_dir($path)) {
        $removed += @unlink($path) ? 1 : 0;

        return true;
    }

    foreach (array_diff(@scandir($path) ?: [], ['.', '..']) as $name) {
        if (! wc_wipe($path.'/'.$name, $keep, $until, $most, $removed)) {
            return false;
        }
    }

    // A folder that holds something that stays refuses this by itself.
    $removed += @rmdir($path) ? 1 : 0;

    return true;
}

$root = __DIR__;

// A run of the scheduled tasks holds a lock while it works (cron.php). None starts any
// more, as wc-cron.php is gone, and the maintenance file makes this one end after the
// task at hand.
foreach ($job['apps'] as $name) {
    $app = $root.'/'.$name;
    $lock = is_file($app.'/.deploy/cron.lock') ? @fopen($app.'/.deploy/cron.lock', 'r+') : false;

    if ($lock === false) {
        continue;
    }

    // Busy only where another process holds it, not where the host cannot lock at all.
    if (! flock($lock, LOCK_EX | LOCK_NB, $blocked) && $blocked) {
        $closed = $app.'/storage/framework/maintenance.php';

        if (is_dir(dirname($closed)) && ! is_file($closed)) {
            @file_put_contents($closed, "<?php\n// wc-deploy\nhttp_response_code(503);\nexit('Updating.');\n");
        }

        echo json_encode(['ok' => true, 'busy' => true, 'more' => true, 'removed' => 0]);
        exit;
    }

    fclose($lock);
}

$keep = [__FILE__ => true];

foreach ($job['keep'] as $name) {
    $keep[$root.'/'.$name] = true;
}

$removed = 0;
$until = time() + $job['seconds'];
$done = true;

// The order matters: no page first, then no secrets, then the rest. The hosting counts the
// room of the account in .ftpquota.
foreach ([...$job['first'], ...array_diff(@scandir($root) ?: [], ['.', '..', '.ftpquota'])] as $name) {
    $path = wc_below($root, $name);

    if ($path !== null && ! wc_wipe($path, $keep, $until, $job['most'], $removed)) {
        $done = false;

        break;
    }
}

if ($done) {
    @unlink(__FILE__);
}

echo json_encode(['ok' => true, 'more' => ! $done, 'removed' => $removed]);
