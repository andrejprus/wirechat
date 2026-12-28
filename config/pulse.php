<?php

use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\PulsePage;
use Laravel\Pulse\Http\Middleware\Authorize;
use Laravel\Pulse\Recorders;

/*
 * Laravel Pulse, application only (a development dependency). Full
 * administrators read it at /admin/pulse. It records exceptions, queues and slow
 * work: no accounts, cache keys, outgoing addresses or message contents.
 */
return [

    'domain' => null,

    'path' => 'admin/pulse',

    'enabled' => env('PULSE_ENABLED', true),

    'storage' => [
        'driver' => 'database',
        'trim' => ['keep' => '7 days'],
        'database' => ['connection' => null, 'chunk' => 1000],
    ],

    'ingest' => [
        'driver' => 'storage',
        'buffer' => 5_000,
        'trim' => ['lottery' => [1, 1_000], 'keep' => '7 days'],
    ],

    'cache' => null,

    'middleware' => [
        'web',
        'auth',
        'verified',
        EnsureAdministrator::class,
        Authorize::class,
        PulsePage::class,
    ],

    'recorders' => [
        Recorders\Exceptions::class => ['enabled' => true, 'sample_rate' => 1, 'location' => true, 'ignore' => []],
        Recorders\Queues::class => ['enabled' => true, 'sample_rate' => 1, 'ignore' => []],
        Recorders\SlowJobs::class => ['enabled' => true, 'sample_rate' => 1, 'threshold' => 1000, 'ignore' => []],
        Recorders\SlowQueries::class => [
            'enabled' => true,
            'sample_rate' => 1,
            'threshold' => 1000,
            'location' => true,
            'max_query_length' => 2000,
            'ignore' => ['/(["`])pulse_[\w]+?\1/'],
        ],
        Recorders\SlowRequests::class => ['enabled' => true, 'sample_rate' => 1, 'threshold' => 1000, 'ignore' => [
            '#^/admin/pulse#',
            // A Livewire update is filed under the page's own address, and these hold a secret.
            '#(reset-password|email/verify|invites)/#',
        ]],
    ],

];
