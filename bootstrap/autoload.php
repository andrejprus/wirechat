<?php

use Composer\Autoload\ClassLoader;

/*
 * The application classes share app/ with the package but are excluded from
 * its optimized class map. This loader also resolves them with --no-dev and
 * when running Testbench with an authoritative class map.
 */
$loader = new ClassLoader;
$loader->addPsr4('App\\', dirname(__DIR__).'/app');
$loader->register();
