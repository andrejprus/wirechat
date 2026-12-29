<?php

/*
 * deploy/deploy.py uploads this under a random name, asks it once what the host
 * offers and it deletes itself. Old syntax on purpose: a host with an old PHP
 * must still be able to say which version it has.
 */
$job = json_decode(base64_decode('__JOB__'), true);
$token = isset($_POST['token']) ? $_POST['token'] : null;

if (! is_array($job) || ! is_string($token) || ! hash_equals($job['token'], hash('sha256', $token))) {
    http_response_code(404);
    exit;
}

$owner = fileowner(__FILE__);
@unlink(__FILE__);

if (time() > $job['expires']) {
    http_response_code(404);
    exit;
}

$disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
$usable = function ($name) use ($disabled) {
    return function_exists($name) && ! in_array($name, $disabled, true);
};

// Whether PHP runs as the account that uploads the files.
$own = __DIR__.'/wc-run-owner-'.md5(uniqid('', true)).'.txt';
$sameUser = false;

if (@file_put_contents($own, 'x') !== false) {
    clearstatcache();
    $sameUser = fileowner($own) === $owner;
    @unlink($own);
}

$command = trim((string) ini_get('sendmail_path'));
$binary = $command === '' ? '' : (string) strtok($command, ' ');
$application = __DIR__.'/'.$job['base'];
$sqlite = class_exists('SQLite3') ? SQLite3::version() : null;
$free = $usable('disk_free_space') ? @disk_free_space(__DIR__) : false;

header('Content-Type: application/json');
header('Cache-Control: no-store');
echo json_encode([
    'php' => PHP_VERSION,
    'id' => PHP_VERSION_ID,
    'sapi' => PHP_SAPI,
    'extensions' => get_loaded_extensions(),
    'webp' => function_exists('imagewebp'),
    'sqlite' => $sqlite ? $sqlite['versionString'] : null,
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time'),
    'free' => $free === false ? null : $free,
    'same_user' => $sameUser,
    'application_writable' => @is_dir($application) && @is_writable($application),
    'proc_open' => $usable('proc_open'),
    'symlink' => $usable('symlink'),
    'sendmail' => $binary !== '' && @is_executable($binary) ? $binary : null,
    'https' => ! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
