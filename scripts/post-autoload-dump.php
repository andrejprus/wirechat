<?php

/*
 * Composer "post-autoload-dump" of this repository. Testbench is a development
 * dependency, so `composer install --no-dev` has to do without it.
 */

$commands = is_file('vendor/bin/testbench')
    ? ['vendor/bin/testbench package:purge-skeleton', 'vendor/bin/testbench package:discover']
    : [];

foreach ([...$commands, 'artisan package:discover'] as $command) {
    passthru(escapeshellarg(PHP_BINARY).' '.$command.' --ansi', $status);

    if ($status !== 0) {
        exit($status);
    }
}
