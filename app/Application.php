<?php

namespace App;

use Illuminate\Foundation\Application as LaravelApplication;

/**
 * The demo application of the package. Laravel reads the application namespace
 * from the "autoload" section of composer.json, but "App\" must stay in
 * "autoload-dev" so that applications requiring the package never get it.
 */
class Application extends LaravelApplication
{
    #[\Override]
    protected $namespace = 'App\\';
}
