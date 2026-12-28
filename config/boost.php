<?php

use Laravel\Boost\Mcp\Tools\BrowserLogs;

/*
 * Laravel Boost, the MCP server and guidelines for coding agents. Development
 * only, not part of the package. Its guidelines go into AGENTS.md below the
 * project's own rules; the excluded parts ask for tests, which this repository
 * does not have (.ai/skills holds trimmed copies for the same reason, taken
 * from Boost 2.11). After a change run `php artisan boost:update`.
 */
return [

    'enabled' => env('BOOST_ENABLED', true),

    // The watcher would add a route without sign-in or CSRF check and a script to every page.
    'browser_logs_watcher' => false,

    'enforce_tests' => false,

    'rules' => ['enabled' => false],

    // There is no browser watcher, so no tool that reads what it would have written.
    'mcp' => ['tools' => ['exclude' => [BrowserLogs::class]]],

    'guidelines' => [
        'exclude' => ['foundation', 'laravel/core', 'deployments', 'tests', 'pest/core', 'phpunit/core'],
    ],

    'skills' => [
        // pulse-development and infer-conventions would publish migrations and write rule files.
        'exclude' => ['testing-best-practices', 'pest-testing', 'pulse-development', 'infer-conventions'],
    ],

];
