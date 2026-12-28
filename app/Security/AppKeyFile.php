<?php

declare(strict_types=1);

namespace App\Security;

use Illuminate\Foundation\Application;
use RuntimeException;

/** Takes the application key from its own file, when one is configured. */
final class AppKeyFile
{
    /** Runs as soon as the configuration is loaded, before anything reads the key. */
    public static function apply(Application $app): void
    {
        $environment = $app->environmentFilePath();

        // Laravel skips an environment file it cannot read and would fail later on a missing setting.
        if (! $app->configurationIsCached() && is_file($environment) && ! is_readable($environment)) {
            throw new RuntimeException('The environment file is not readable by the user PHP runs as: '.$environment);
        }

        $config = $app->make('config');
        $path = ProjectPath::resolve((string) $config->get('security.key_file'));

        if ($path === '') {
            return;
        }

        $keys = is_file($path) && is_readable($path)
            ? array_values(array_filter(array_map(trim(...), (array) file($path))))
            : [];

        // Never fall back silently: another key would make the stored values unreadable.
        if ($keys === []) {
            throw new RuntimeException('The application key file is missing, empty or unreadable by the user PHP runs as: '.$path);
        }

        $config->set('app.key', $keys[0]);
        $config->set('app.previous_keys', array_slice($keys, 1));
    }
}
