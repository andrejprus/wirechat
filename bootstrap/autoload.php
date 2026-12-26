<?php

use Composer\Autoload\ClassLoader;

/*
 * "App\" is in "autoload-dev" only, so that applications requiring the package
 * never get it, and `composer install --no-dev` leaves it out. The application
 * registers it itself. A loader of its own also works with an authoritative
 * class map (`composer install -a`).
 */
$loader = new ClassLoader;
$loader->addPsr4('App\\', dirname(__DIR__).'/app');
$loader->register();
